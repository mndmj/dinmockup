// Self-contained test runner for the local staging site.
// It prepares everything the suites need (helper PHP files, a sample ZIP, a
// temporary admin user), runs every suite, then removes its own test data.
// Usage: node scripts/run-tests.cjs            (needs Docker, the stack running, and Chrome)
const { execFileSync, spawnSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');

const root = path.join(__dirname, '..');
const scripts = __dirname;
const artifacts = path.join(root, 'artifacts');
const CONTAINER = 'din-mockup-wordpress-1';
const TEST_USER = 'dm_wizard_test';
const TEST_PASS = 'WizTest!2026';
const SAMPLE_ZIP = 'wizard-sample.zip';

const docker = (...args) => execFileSync('docker', ['compose', 'exec', '-T', 'wordpress', ...args], { cwd: root, encoding: 'utf8' });
const dockerCp = (from, to) => execFileSync('docker', ['cp', from, to], { cwd: root });
const wpPhp = (code) => docker('php', '-r', `$_SERVER['HTTP_HOST']='127.0.0.1:8084'; require '/var/www/html/wp-load.php'; ${code}`);

// 1. Helper PHP files and sample ZIP live inside the container, so copy them fresh each run.
function prepare() {
  for (const f of ['setup-sample-package.php', 'test-package-validation.php', 'test-preview-selection.php']) {
    dockerCp(path.join(scripts, f), `${CONTAINER}:/tmp/${f}`);
  }
  wpPhp(`$psd="8BPS".pack("n",1).str_repeat("\\0",6).pack("n",3).pack("N",1200).pack("N",1200).pack("n",8).pack("n",3).str_repeat("\\0",1024);
    $p='/tmp/${SAMPLE_ZIP}'; @unlink($p); $z=new ZipArchive; $z->open($p, ZipArchive::CREATE);
    foreach (['a'=>[34,113,177],'b'=>[214,99,56],'c'=>[60,160,90]] as $n=>$c) { $im=imagecreatetruecolor(600,600); imagefill($im,0,0,imagecolorallocate($im,...$c)); ob_start(); imagejpeg($im); $z->addFromString("previews/cover-$n.jpg", ob_get_clean()); }
    $z->addFromString('Wizard Card.psd', $psd); $z->close();`);
  dockerCp(`${CONTAINER}:/tmp/${SAMPLE_ZIP}`, path.join(artifacts, SAMPLE_ZIP));
  wpPhp(`if(!username_exists('${TEST_USER}')){ $u=wp_create_user('${TEST_USER}','${TEST_PASS}','runner@example.test'); (new WP_User($u))->set_role('administrator'); }`);
}

// 2. Remove everything the suites create, then restore upload ownership.
function cleanup() {
  wpPhp(`foreach (get_posts(['post_type'=>'dm_mockup','post_status'=>'any','numberposts'=>-1,'s'=>'Wizard test']) as $p) wp_delete_post($p->ID, true);
    foreach (get_posts(['post_type'=>'dm_mockup','post_status'=>'any','numberposts'=>-1,'s'=>'Responsive wizard']) as $p) wp_delete_post($p->ID, true);
    $u=get_user_by('login','${TEST_USER}');
    if($u) foreach (get_posts(['post_type'=>'dm_mockup','post_status'=>['auto-draft','draft'],'author'=>$u->ID,'numberposts'=>-1]) as $p) { if (in_array($p->post_title, ['', 'Auto Draft'], true)) wp_delete_post($p->ID, true); }
    require_once ABSPATH.'wp-admin/includes/user.php'; if($u) wp_delete_user($u->ID);`);
  docker('chown', '-R', 'www-data:www-data', '/var/www/html/wp-content/uploads/dm-packages');
}

// 3. Suites, in order. Each one must exit 0.
const suites = [
  { name: 'package validation (PHP)', cmd: ['docker', ['compose', 'exec', '-T', 'wordpress', 'php', '/tmp/test-package-validation.php']] },
  { name: 'preview selection (PHP)', cmd: ['docker', ['compose', 'exec', '-T', 'wordpress', 'php', '/tmp/test-preview-selection.php']] },
  { name: 'catalog filters (browser)', cmd: ['node', [path.join(scripts, 'test-catalog-filters.cjs')]] },
  { name: 'filter responsive (browser)', cmd: ['node', [path.join(scripts, 'check-filter-responsive.cjs')]] },
  { name: 'admin wizard (browser)', cmd: ['node', [path.join(scripts, 'test-admin-wizard.cjs')], { DM_ZIP: SAMPLE_ZIP }] },
  { name: 'admin wizard responsive (browser)', cmd: ['node', [path.join(scripts, 'check-wizard-responsive.cjs')]] },
  { name: 'oversized upload notice (browser)', cmd: ['node', [path.join(scripts, 'test-upload-limit.cjs')]] },
];

let results = [];
try {
  prepare();
  for (const s of suites) {
    const [bin, args, extra] = s.cmd;
    const r = spawnSync(bin, args, { cwd: root, encoding: 'utf8', env: { ...process.env, ...(extra || {}) }, timeout: 600000 });
    const ok = r.status === 0;
    results.push({ name: s.name, ok, status: r.status });
    console.log(`${ok ? 'PASS' : 'FAIL'}  ${s.name}`);
    if (!ok) console.log((r.stdout || '').split('\n').filter((l) => /FAIL|Error/.test(l)).slice(0, 8).join('\n') + (r.stderr ? '\n' + r.stderr.slice(0, 400) : ''));
  }
} catch (e) {
  console.error('Runner error:', e.message);
  results.push({ name: 'runner', ok: false });
} finally {
  try { cleanup(); } catch (e) { console.error('Cleanup failed:', e.message); }
}
const failed = results.filter((r) => !r.ok).length;
console.log(failed ? `\n${failed} suite(s) FAILED` : `\nALL ${results.length} SUITES PASS`);
process.exit(failed ? 1 : 0);
