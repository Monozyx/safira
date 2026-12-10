const path = require('node:path');
const express = require('express');
const session = require('express-session');
const MySQLStore = require('express-mysql-session')(session);
const mysql = require('mysql2/promise');
const bcrypt = require('bcryptjs');

const app = express();
const port = Number(process.env.PORT || 10000);
const sessionCookieName = 'safira.sid.v2';
const database = {
  host: process.env.SAFIRA_DB_HOST || '127.0.0.1',
  port: Number(process.env.SAFIRA_DB_PORT || 3306),
  database: process.env.SAFIRA_DB_NAME || 'safira',
  user: process.env.SAFIRA_DB_USER || 'root',
  password: process.env.SAFIRA_DB_PASSWORD || '',
  ...(process.env.SAFIRA_DB_SSL === 'true' ? { ssl: { minVersion: 'TLSv1.2' } } : {}),
  waitForConnections: true,
  connectionLimit: 10,
  timezone: '+08:00',
};
const pool = mysql.createPool(database);
// Reuse the app pool so session queries always use the same TiDB TLS settings.
const sessionStore = new MySQLStore({ createDatabaseTable: true }, pool);

const ROUTES = {
  Medical: 'Clinic', Fire: 'Security', 'Hazardous Material': 'Security', Security: 'Security',
  'Suspicious Activity': 'Security', 'Violence or Threat': 'Security', 'Missing Person': 'Security',
  Earthquake: 'Security', Flooding: 'Maintenance', Plumbing: 'Maintenance', Electrical: 'Maintenance',
  Mechanical: 'Maintenance', 'Elevator Entrapment': 'Maintenance',
};
const DEPARTMENTS = ['Clinic', 'Security', 'Maintenance'];
const STATUSES = ['Reported', 'Acknowledged', 'Responding', 'Resolved'];

app.set('trust proxy', 1);
app.use(express.urlencoded({ extended: false, limit: '20kb' }));
app.use(express.json({ limit: '20kb' }));
app.use(session({
  name: sessionCookieName,
  secret: process.env.SESSION_SECRET || 'local-development-only-change-this-secret',
  store: sessionStore,
  resave: false,
  saveUninitialized: false,
  cookie: { httpOnly: true, sameSite: 'lax', secure: process.env.NODE_ENV === 'production' },
}));

function safeUser(user) {
  if (!user) return null;
  return { id: Number(user.id), username: user.username, name: user.name, role: user.role, department: user.department || null };
}
function requireUser(req, res, roles = ['reporter', 'responder', 'admin']) {
  if (!req.session.user) { res.status(401).json({ error: 'Please log in.' }); return null; }
  if (!roles.includes(req.session.user.role)) { res.status(403).json({ error: 'You do not have access to this.' }); return null; }
  return req.session.user;
}
function homeFor(user) {
  return user.role === 'admin' ? 'admin.html' : user.role === 'responder' ? 'responder.html' : 'index.html';
}
function msNow() { return Date.now(); }
function clean(value) { return typeof value === 'string' ? value.trim() : ''; }
function integer(value) { const number = Number.parseInt(value, 10); return Number.isFinite(number) ? number : 0; }

app.get('/health', async (_req, res) => {
  try { await pool.query('SELECT 1'); res.json({ ok: true }); }
  catch { res.status(503).json({ ok: false }); }
});
app.get('/api/session', (req, res) => res.json({ user: safeUser(req.session.user) }));
app.post('/api/login', async (req, res, next) => {
  try {
    const username = clean(req.body.username);
    const password = typeof req.body.password === 'string' ? req.body.password : '';
    const [rows] = await pool.execute('SELECT id, username, password_hash, name, role, department FROM users WHERE username = ? LIMIT 1', [username]);
    const row = rows[0];
    const passwordHash = row?.password_hash?.replace(/^\$2y\$/, '$2a$');
    if (!row || !await bcrypt.compare(password, passwordHash)) return res.status(401).json({ error: 'Wrong ID number or password.' });
    req.session.regenerate(error => {
      if (error) return next(error);
      req.session.user = safeUser(row);
      req.session.save(saveError => saveError ? next(saveError) : res.json({ user: req.session.user, home: homeFor(req.session.user) }));
    });
  } catch (error) { next(error); }
});
app.post('/api/signup', async (req, res, next) => {
  try {
    const idnum = clean(req.body.idnum);
    const firstName = clean(req.body.first_name);
    const middleName = clean(req.body.middle_name);
    const lastName = clean(req.body.last_name);
    const roleChoice = clean(req.body.role || 'reporter');
    const staffCode = clean(req.body.code);
    const password = typeof req.body.password === 'string' ? req.body.password : '';
    const password2 = typeof req.body.password2 === 'string' ? req.body.password2 : '';
    const name = [firstName, middleName, lastName].filter(Boolean).join(' ');
    const isReporter = roleChoice === 'reporter';
    const isResponder = DEPARTMENTS.includes(roleChoice);
    if (!/^\d{6,12}$/.test(idnum)) return res.status(400).json({ error: 'ID number must be 6 to 12 digits.' });
    if (!firstName || !lastName || [firstName, middleName, lastName].some(part => part.length > 80)) return res.status(400).json({ error: 'Enter a valid first and last name. Middle name is optional.' });
    if (!isReporter && !isResponder) return res.status(400).json({ error: 'Choose a valid role.' });
    if (isResponder && (!process.env.SAFIRA_STAFF_CODE || staffCode !== process.env.SAFIRA_STAFF_CODE)) return res.status(400).json({ error: 'Wrong staff access code. Ask your administrator.' });
    if (password.length < 6) return res.status(400).json({ error: 'Password must be at least 6 characters.' });
    if (password !== password2) return res.status(400).json({ error: 'Passwords do not match.' });
    const role = isReporter ? 'reporter' : 'responder';
    const department = isResponder ? roleChoice : null;
    const passwordHash = await bcrypt.hash(password, 12);
    const [result] = await pool.execute('INSERT INTO users (username, password_hash, name, first_name, middle_name, last_name, role, department) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [idnum, passwordHash, name, firstName, middleName || null, lastName, role, department]);
    const user = { id: result.insertId, username: idnum, name, role, department };
    req.session.regenerate(error => {
      if (error) return next(error);
      req.session.user = user;
      req.session.save(saveError => saveError ? next(saveError) : res.json({ user, home: homeFor(user) }));
    });
  } catch (error) {
    if (error.code === 'ER_DUP_ENTRY') return res.status(409).json({ error: 'An account with this ID number already exists. Try logging in.' });
    next(error);
  }
});
app.post('/api/logout', (req, res, next) => req.session.destroy(error => {
  if (error) return next(error);
  res.clearCookie(sessionCookieName, { httpOnly: true, sameSite: 'lax', secure: process.env.NODE_ENV === 'production' });
  res.json({ ok: true });
}));

app.get('/api/profile', async (req, res, next) => {
  const user = requireUser(req, res); if (!user) return;
  try {
    const [rows] = await pool.execute('SELECT username, name, first_name, middle_name, last_name, role, department FROM users WHERE id = ?', [user.id]);
    if (!rows[0]) return res.status(404).json({ error: 'Profile not found.' });
    res.json({ profile: rows[0], editable: user.role !== 'admin' });
  } catch (error) { next(error); }
});
app.post('/api/profile', async (req, res, next) => {
  const user = requireUser(req, res, ['reporter', 'responder']); if (!user) return;
  const first = clean(req.body.first_name), middle = clean(req.body.middle_name), last = clean(req.body.last_name);
  if (!first || !last || [first, middle, last].some(part => part.length > 80)) return res.status(400).json({ error: 'Enter a valid first and last name. Each name must be 80 characters or fewer.' });
  try {
    const name = [first, middle, last].filter(Boolean).join(' ');
    await pool.execute('UPDATE users SET first_name = ?, middle_name = ?, last_name = ?, name = ? WHERE id = ?', [first, middle || null, last, name, user.id]);
    req.session.user.name = name;
    res.json({ ok: true, message: 'Your profile has been updated.' });
  } catch (error) { next(error); }
});
app.post('/api/change-password', async (req, res, next) => {
  const user = requireUser(req, res); if (!user) return;
  const current = typeof req.body.current_password === 'string' ? req.body.current_password : '';
  const nextPassword = typeof req.body.new_password === 'string' ? req.body.new_password : '';
  if (nextPassword.length < 6) return res.status(400).json({ error: 'The new password must be at least 6 characters.' });
  if (nextPassword !== req.body.confirm_password) return res.status(400).json({ error: 'The new passwords do not match.' });
  try {
    const [rows] = await pool.execute('SELECT password_hash FROM users WHERE id = ?', [user.id]);
    const hash = rows[0]?.password_hash?.replace(/^\$2y\$/, '$2a$');
    if (!hash || !await bcrypt.compare(current, hash)) return res.status(400).json({ error: 'The current password is incorrect.' });
    await pool.execute('UPDATE users SET password_hash = ? WHERE id = ?', [await bcrypt.hash(nextPassword, 12), user.id]);
    res.json({ ok: true, message: 'Your password has been changed.' });
  } catch (error) { next(error); }
});
app.get('/api/settings', async (req, res, next) => {
  const user = requireUser(req, res); if (!user) return;
  try {
    const [rows] = await pool.execute('SELECT report_received, responder_responding, report_resolved FROM notification_preferences WHERE user_id = ?', [user.id]);
    res.json({ preferences: rows[0] || { report_received: 1, responder_responding: 1, report_resolved: 1 } });
  } catch (error) { next(error); }
});
app.post('/api/settings', async (req, res, next) => {
  const user = requireUser(req, res, ['reporter']); if (!user) return;
  try {
    await pool.execute('INSERT INTO notification_preferences (user_id, report_received, responder_responding, report_resolved) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE report_received = VALUES(report_received), responder_responding = VALUES(responder_responding), report_resolved = VALUES(report_resolved)', [user.id, req.body.report_received ? 1 : 0, req.body.responder_responding ? 1 : 0, req.body.report_resolved ? 1 : 0]);
    res.json({ ok: true, message: 'Notification preferences saved.' });
  } catch (error) { next(error); }
});

app.get('/api/reporters', async (req, res, next) => {
  const user = requireUser(req, res, ['admin']); if (!user) return;
  try { const [reporters] = await pool.query("SELECT id, username, name FROM users WHERE role = 'reporter' ORDER BY name"); res.json({ reporters }); }
  catch (error) { next(error); }
});
app.all('/api', async (req, res, next) => {
  const user = requireUser(req, res); if (!user) return;
  try {
    const action = req.query.action || req.body.action || '';
    if (action === 'announcements') {
      const [announcements] = await pool.query("SELECT a.id, a.title, a.message, a.created_at, a.expires_at, u.name AS author FROM announcements a JOIN users u ON u.id = a.created_by WHERE a.expires_at IS NULL OR a.expires_at > CURRENT_TIMESTAMP ORDER BY a.created_at DESC LIMIT 50");
      return res.json({ announcements });
    }
    if (action === 'active_alert') {
      const [rows] = await pool.query("SELECT a.id, a.type, a.message, a.created_at, u.name AS created_by FROM emergency_alerts a JOIN users u ON u.id = a.created_by WHERE a.is_active = 1 ORDER BY a.created_at DESC LIMIT 1");
      const alert = rows[0];
      if (alert && user.role === 'admin') {
        const [checkins] = await pool.execute('SELECT u.id, u.name, u.role, c.checked_in_at FROM emergency_checkins c JOIN users u ON u.id = c.user_id WHERE c.alert_id = ? ORDER BY c.checked_in_at DESC', [alert.id]);
        alert.checkins = checkins;
      } else if (alert) {
        const [checkins] = await pool.execute('SELECT 1 FROM emergency_checkins WHERE alert_id = ? AND user_id = ?', [alert.id, user.id]);
        alert.checked_in = checkins.length > 0;
      }
      return res.json({ alert: alert || null });
    }
    if (action === 'dashboard') {
      if (user.role !== 'admin') return res.status(403).json({ error: 'You do not have access to this.' });
      const [[summary]] = await pool.query("SELECT COUNT(*) AS total, SUM(status <> 'Resolved') AS unresolved, SUM(status = 'Acknowledged') AS acknowledged, SUM(status = 'Responding') AS responding, SUM(status = 'Reported') AS reported FROM reports");
      const [departments] = await pool.query('SELECT department, COUNT(*) AS total FROM reports GROUP BY department ORDER BY department');
      return res.json({ summary, departments });
    }
    if (action === 'admin_stats') {
      if (user.role !== 'admin') return res.status(403).json({ error: 'You do not have access to this.' });
      const today = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Manila', year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date());
      const thisMonth = today.slice(0, 7);
      const view = req.query.view === 'month' ? 'month' : 'day';
      let value = clean(req.query.value);
      const valid = view === 'month' ? /^\d{4}-\d{2}$/.test(value) && value <= thisMonth : /^\d{4}-\d{2}-\d{2}$/.test(value) && value <= today;
      if (!valid) value = view === 'month' ? thisMonth : today;
      const start = new Date(`${value}${view === 'month' ? '-01' : ''}T00:00:00+08:00`);
      const end = new Date(start);
      if (view === 'month') end.setUTCMonth(end.getUTCMonth() + 1); else end.setUTCDate(end.getUTCDate() + 1);
      const [currentRows] = await pool.execute("SELECT COUNT(*) AS total, SUM(status = 'Reported') AS reported, SUM(status = 'Acknowledged') AS acknowledged, SUM(status = 'Responding') AS responding, SUM(status = 'Resolved') AS resolved FROM reports WHERE created_at >= ? AND created_at < ?", [start.getTime(), end.getTime()]);
      const history = async (format, limit) => {
        const [rows] = await pool.query(`SELECT DATE_FORMAT(FROM_UNIXTIME(created_at / 1000), '${format}') AS period, COUNT(*) AS total, SUM(status = 'Reported') AS reported, SUM(status = 'Responding') AS responding, SUM(status = 'Resolved') AS resolved FROM reports GROUP BY period ORDER BY period DESC LIMIT ${limit}`);
        return rows;
      };
      const label = view === 'month' ? start.toLocaleString('en-US', { month: 'long', year: 'numeric', timeZone: 'Asia/Manila' }) : `${value === today ? 'Today, ' : ''}${start.toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric', timeZone: 'Asia/Manila' })}`;
      const stats = Object.fromEntries(Object.entries(currentRows[0]).map(([key, val]) => [key, Number(val || 0)]));
      return res.json({ view, value, today, thisMonth, label, stats, days: await history('%Y-%m-%d', 14), months: await history('%Y-%m', 12) });
    }
    if (action === 'create') {
      if (req.method !== 'POST') return res.status(405).json({ error: 'Use POST.' });
      if (user.role === 'responder') return res.status(403).json({ error: 'Responders cannot send reports.' });
      const category = clean(req.body.category), room = clean(req.body.room), details = clean(req.body.details);
      if (!ROUTES[category]) return res.status(400).json({ error: 'Choose an emergency type.' });
      if (!room) return res.status(400).json({ error: 'Enter the room number.' });
      if (room.length > 50) return res.status(400).json({ error: 'Room number is too long.' });
      if (details.length > 500) return res.status(400).json({ error: 'Details are too long (max 500 characters).' });
      const now = msNow(), department = ROUTES[category];
      const [result] = await pool.execute("INSERT INTO reports (category, department, room, details, status, created_at, updated_at, reporter_id) VALUES (?, ?, ?, ?, 'Reported', ?, ?, ?)", [category, department, room, details, now, now, user.id]);
      await pool.execute("INSERT INTO status_log (report_id, status, at) VALUES (?, 'Reported', ?)", [result.insertId, now]);
      return res.json({ id: result.insertId, department, status: 'Reported', created_at: now });
    }
    if (action === 'get') {
      const [rows] = await pool.execute('SELECT id, category, department, status, created_at, updated_at, reporter_id FROM reports WHERE id = ?', [integer(req.query.id)]);
      const report = rows[0];
      if (!report || (user.role === 'reporter' && Number(report.reporter_id) !== user.id) || (user.role === 'responder' && report.department !== user.department)) return res.status(404).json({ error: 'Report not found.' });
      delete report.reporter_id;
      return res.json(report);
    }
    if (action === 'history') {
      let reporterId;
      if (user.role === 'admin') {
        reporterId = integer(req.query.reporter_id);
        if (!reporterId) return res.status(400).json({ error: 'Select a valid reporter account.' });
        const [accounts] = await pool.execute("SELECT id FROM users WHERE id = ? AND role = 'reporter'", [reporterId]);
        if (!accounts.length) return res.status(404).json({ error: 'Reporter account not found.' });
      } else if (user.role === 'reporter') reporterId = user.id;
      else return res.status(403).json({ error: 'You do not have access to report history.' });
      const [reports] = await pool.execute('SELECT id, category, department, room, details, status, created_at FROM reports WHERE reporter_id = ? ORDER BY created_at DESC LIMIT 100', [reporterId]);
      return res.json({ reports });
    }
    if (action === 'list') {
      if (user.role === 'reporter') return res.status(403).json({ error: 'You do not have access to this.' });
      const department = user.role === 'responder' ? user.department : clean(req.query.department);
      if (!DEPARTMENTS.includes(department)) return res.status(400).json({ error: 'Unknown department.' });
      const sql = user.role === 'admin'
        ? 'SELECT r.*, u.username AS reporter_student_id FROM reports r LEFT JOIN users u ON u.id = r.reporter_id WHERE r.department = ? ORDER BY r.created_at DESC LIMIT 50'
        : 'SELECT * FROM reports WHERE department = ? ORDER BY created_at DESC LIMIT 50';
      const [reports] = await pool.execute(sql, [department]);
      return res.json({ reports });
    }
    if (action === 'status') {
      if (req.method !== 'POST') return res.status(405).json({ error: 'Use POST.' });
      if (user.role === 'reporter') return res.status(403).json({ error: 'You do not have access to this.' });
      const id = integer(req.body.id), status = clean(req.body.status);
      if (!STATUSES.includes(status)) return res.status(400).json({ error: 'Invalid status.' });
      const [rows] = await pool.execute('SELECT department FROM reports WHERE id = ?', [id]);
      if (!rows[0]) return res.status(404).json({ error: 'Report not found.' });
      if (user.role === 'responder' && rows[0].department !== user.department) return res.status(403).json({ error: 'Not your department.' });
      const now = msNow();
      await pool.execute('UPDATE reports SET status = ?, updated_at = ? WHERE id = ?', [status, now, id]);
      await pool.execute('INSERT INTO status_log (report_id, status, at) VALUES (?, ?, ?)', [id, status, now]);
      return res.json({ id, status });
    }
    if (action === 'stats') {
      if (user.role === 'reporter') return res.status(403).json({ error: 'You do not have access to this.' });
      const department = user.role === 'responder' ? user.department : clean(req.query.department);
      if (!DEPARTMENTS.includes(department)) return res.status(400).json({ error: 'Unknown department.' });
      const today = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Manila', year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date());
      const thisMonth = today.slice(0, 7);
      const view = req.query.view === 'month' ? 'month' : 'day';
      let value = clean(req.query.value);
      const valid = view === 'month' ? /^\d{4}-\d{2}$/.test(value) && value <= thisMonth : /^\d{4}-\d{2}-\d{2}$/.test(value) && value <= today;
      if (!valid) value = view === 'month' ? thisMonth : today;
      const start = new Date(`${value}${view === 'month' ? '-01' : ''}T00:00:00+08:00`);
      const end = new Date(start);
      if (view === 'month') end.setUTCMonth(end.getUTCMonth() + 1); else end.setUTCDate(end.getUTCDate() + 1);
      const [rows] = await pool.execute("SELECT COUNT(*) AS total, SUM(status = 'Reported') AS reported, SUM(status = 'Acknowledged') AS acknowledged, SUM(status = 'Responding') AS responding, SUM(status = 'Resolved') AS resolved FROM reports WHERE department = ? AND created_at >= ? AND created_at < ?", [department, start.getTime(), end.getTime()]);
      const historyFor = async (format, limit) => {
        const [data] = await pool.execute(`SELECT DATE_FORMAT(FROM_UNIXTIME(created_at / 1000), '${format}') AS period, COUNT(*) AS total, SUM(status = 'Reported') AS reported, SUM(status = 'Acknowledged') AS acknowledged, SUM(status = 'Responding') AS responding, SUM(status = 'Resolved') AS resolved FROM reports WHERE department = ? GROUP BY period ORDER BY period DESC LIMIT ${limit}`, [department]);
        return data;
      };
      return res.json({ department, view, value, label: view === 'month' ? start.toLocaleString('en-US', { month: 'long', year: 'numeric', timeZone: 'Asia/Manila' }) : `${value === today ? 'Today, ' : ''}${start.toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric', timeZone: 'Asia/Manila' })}`, today, thisMonth, stats: Object.fromEntries(Object.entries(rows[0]).map(([key, val]) => [key, Number(val || 0)])), days: await historyFor('%Y-%m-%d', 14), months: await historyFor('%Y-%m', 12) });
    }
    if (action === 'create_announcement') {
      if (req.method !== 'POST') return res.status(405).json({ error: 'Use POST.' });
      if (user.role !== 'admin') return res.status(403).json({ error: 'Only admins can post announcements.' });
      const title = clean(req.body.title), message = clean(req.body.message);
      if (!title || title.length > 150 || !message || message.length > 5000) return res.status(400).json({ error: 'Enter a title (up to 150 characters) and message (up to 5000 characters).' });
      const [result] = await pool.execute('INSERT INTO announcements (title, message, created_by) VALUES (?, ?, ?)', [title, message, user.id]);
      return res.json({ id: result.insertId });
    }
    if (action === 'activate_alert') {
      if (req.method !== 'POST') return res.status(405).json({ error: 'Use POST.' });
      if (user.role !== 'admin') return res.status(403).json({ error: 'Only admins can activate alerts.' });
      const message = clean(req.body.message);
      if (!message || message.length > 5000) return res.status(400).json({ error: 'Enter approved safety instructions (up to 5000 characters).' });
      await pool.query('UPDATE emergency_alerts SET is_active = 0, ended_at = CURRENT_TIMESTAMP WHERE is_active = 1');
      const [result] = await pool.execute("INSERT INTO emergency_alerts (type, message, is_active, created_by) VALUES ('Earthquake', ?, 1, ?)", [message, user.id]);
      return res.json({ id: result.insertId });
    }
    if (action === 'end_alert') {
      if (req.method !== 'POST') return res.status(405).json({ error: 'Use POST.' });
      if (user.role !== 'admin') return res.status(403).json({ error: 'Only admins can end alerts.' });
      const [result] = await pool.execute('UPDATE emergency_alerts SET is_active = 0, ended_at = CURRENT_TIMESTAMP WHERE id = ? AND is_active = 1', [integer(req.body.id)]);
      return res.json({ ended: result.affectedRows > 0 });
    }
    if (action === 'check_in') {
      if (req.method !== 'POST') return res.status(405).json({ error: 'Use POST.' });
      const [alerts] = await pool.query('SELECT id FROM emergency_alerts WHERE is_active = 1 ORDER BY created_at DESC LIMIT 1');
      if (!alerts[0]) return res.status(409).json({ error: 'There is no active alert.' });
      await pool.execute('INSERT IGNORE INTO emergency_checkins (alert_id, user_id) VALUES (?, ?)', [alerts[0].id, user.id]);
      return res.json({ checked_in: true });
    }
    res.status(400).json({ error: 'Unknown action.' });
  } catch (error) { next(error); }
});

app.use(express.static(path.join(__dirname, 'public'), { index: ['index.html'], dotfiles: 'deny' }));
app.use((error, _req, res, _next) => {
  console.error(error);
  if (res.headersSent) return;
  res.status(500).json({ error: 'The server could not complete that request.' });
});

async function initialize() {
  const [[count]] = await pool.query('SELECT COUNT(*) AS total FROM users');
  if (Number(count.total) === 0) {
    const initialPassword = process.env.SAFIRA_ADMIN_PASSWORD;
    if (!initialPassword) throw new Error('Set SAFIRA_ADMIN_PASSWORD to create the first admin account.');
    await pool.execute('INSERT INTO users (username, password_hash, name, role) VALUES (?, ?, ?, ?)', ['admin', await bcrypt.hash(initialPassword, 12), 'Admin', 'admin']);
  }
  app.listen(port, '0.0.0.0', () => console.log(`SAFIRA listening on ${port}`));
}
initialize().catch(error => { console.error('SAFIRA startup failed:', error.message); process.exit(1); });
