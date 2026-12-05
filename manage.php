<?php
require_once(__DIR__.'/../../config.php');
require_once($CFG->libdir.'/enrollib.php');
require_once($CFG->dirroot.'/cohort/lib.php');
$id = required_param('id', PARAM_INT);
$course = get_course($id);
require_login($course);
$context = context_course::instance($id);
require_capability('enrol/smartcohort:enrol', $context);
require_capability('moodle/course:viewparticipants', $context);
if ($id == SITEID) { throw new moodle_exception('invalidcourseid'); }
$instance = null;
if (!enrol_is_enabled('smartcohort')) { throw new moodle_exception('nopermissions','error','','Smart Cohort Enrolment'); }
$assignable = \enrol_smartcohort\local\access::assignable_roles($context);
$canenrol = !empty($assignable);
$cohorts = [];
foreach (array_merge([$context], $context->get_parent_contexts()) as $ctx) {
    foreach ($DB->get_records('cohort', ['contextid'=>$ctx->id], 'name ASC') as $c) {
        if (\enrol_smartcohort\local\access::can_view_cohort($c, $context, $ctx)) {
            $cohorts[$c->id] = html_entity_decode(format_string($c->name, true, ['context'=>$ctx]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $cohorts[$c->id] = str_replace('&emp;', '&', $cohorts[$c->id]);
        }
    }
}
asort($cohorts, SORT_NATURAL | SORT_FLAG_CASE);
$action = optional_param('action','',PARAM_ALPHA);
$cohortid = optional_param('cohort',0,PARAM_INT);
if ($action !== '') {
    require_sesskey();
    if (!isset($cohorts[$cohortid])) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        http_response_code(403);
        echo json_encode(['message'=>get_string('cohortaccesserror', 'enrol_smartcohort')]);
        exit;
    }
    $members = $DB->get_records_sql('SELECT u.* FROM {user} u JOIN {cohort_members} cm ON cm.userid = u.id WHERE cm.cohortid = :cid AND u.deleted = 0', ['cid'=>$cohortid]);
    $existing = $DB->get_records_sql('SELECT DISTINCT ue.userid FROM {user_enrolments} ue JOIN {enrol} e ON e.id = ue.enrolid WHERE e.courseid = :cid', ['cid'=>$id]);
    $result = [];
    if ($action === 'members') {
        $hasstudents = $DB->record_exists_sql(
            'SELECT 1 FROM {cohort_members} cm JOIN {user} u ON u.id = cm.userid
               JOIN {role_assignments} ra ON ra.userid = u.id
               JOIN {role} r ON r.id = ra.roleid
              WHERE cm.cohortid = :cohort AND u.deleted = 0 AND ra.contextid = :system AND r.shortname = :role',
            ['cohort'=>$cohortid, 'system'=>context_system::instance()->id, 'role'=>'students']);
        foreach ($members as $u) {
            $result[] = ['id'=>(int)$u->id,'name'=>str_replace('&emp;', '&', html_entity_decode(fullname($u), ENT_QUOTES | ENT_HTML5, 'UTF-8')),'username'=>$hasstudents?$u->username:'','status'=>isset($existing[$u->id])?'Enrolled':($u->suspended?'Suspended':'Not enrolled')];
        }
        $result = ['hasstudents'=>$hasstudents, 'members'=>$result];
    } else if ($action === 'enrol' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $selected = array_unique(optional_param_array('users', [], PARAM_INT));
        // Re-evaluate on each write; a client cannot override this permission check.
        $assignable = \enrol_smartcohort\local\access::assignable_roles($context);
        if (!$assignable) {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            http_response_code(403);
            echo json_encode(['message'=>get_string('noroleaccess', 'enrol_smartcohort')]);
            exit;
        }
        $system = context_system::instance();
        $plugin = enrol_get_plugin('smartcohort');
        $result = ['success'=>0,'skipped'=>0,'errors'=>[]];
        foreach ($selected as $uid) {
            if (!isset($members[$uid]) || $members[$uid]->suspended || isset($existing[$uid]) || is_siteadmin($uid) || isguestuser($uid)) { $result['skipped']++; continue; }
            $roles = array_unique(array_map(static function($r) { return (int)$r->roleid; }, get_user_roles($system,$uid,false)));
            if (!$roles || array_diff($roles,array_keys($assignable))) {
                $result['skipped']++; $result['errors'][] = fullname($members[$uid]).': '.get_string(!$roles ? 'nosystemrole' : 'roleblocked', 'enrol_smartcohort'); continue;
            }
            // Serialize requests from this plugin for the same course and user.
            $factory = \core\lock\lock_config::get_lock_factory('enrol_smartcohort');
            $lock = $factory->get_lock($id.':'.$uid, 5);
            if (!$lock) { $result['skipped']++; continue; }
            try {
                if ($DB->record_exists_sql('SELECT 1 FROM {user_enrolments} ue JOIN {enrol} e ON e.id=ue.enrolid WHERE e.courseid=:cid AND ue.userid=:uid',['cid'=>$id,'uid'=>$uid])) { $result['skipped']++; continue; }
                if (!$instance) { $instance = $plugin->ensure_instance($course); }
                $transaction = $DB->start_delegated_transaction();
                try {
                    foreach ($roles as $roleid) { $plugin->enrol_user($instance,$uid,$roleid,0,0,ENROL_USER_ACTIVE); }
                    $transaction->allow_commit();
                    $result['success']++;
                } catch (\Throwable $e) { $transaction->rollback($e); }
            } catch (\Throwable $e) { $result['skipped']++; $result['errors'][] = fullname($members[$uid]).': enrolment failed. Check whether the course enrolment method is disabled.'; }
            finally { $lock->release(); }
        }
    } else { throw new invalid_parameter_exception('Invalid action'); }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($result, JSON_INVALID_UTF8_SUBSTITUTE); exit;
}
$PAGE->set_url('/enrol/smartcohort/manage.php',['id'=>$id]);
$PAGE->set_context($context);
$PAGE->set_pagelayout('embedded');
$PAGE->set_title('Smart Cohort Enrolment');
$PAGE->set_heading('Smart Cohort Enrolment');
$PAGE->requires->js(new moodle_url('/enrol/smartcohort/manage.js', ['v'=>2026120505]));
echo $OUTPUT->header();
?>
<div class="sc-panel" id="sc-panel" data-sesskey="<?=s(sesskey())?>" data-id="<?=$id?>" data-can-enrol="<?=$canenrol ? 1 : 0?>" data-return="<?=s((new moodle_url('/user/index.php',['id'=>$id]))->out(false))?>">
<h3>Smart Cohort Enrolment</h3>
<?php if (!$canenrol) { ?><div class="sc-access-warning" role="status"><?=s(get_string('noroleaccess', 'enrol_smartcohort'))?></div><?php } ?>
<?php if (!$cohorts) { ?><div class="sc-access-warning" role="status"><?=s(get_string('nocohortsaccess', 'enrol_smartcohort'))?></div><?php } ?>
<label for="sc-cohort">Select cohort</label>
<input type="search" id="sc-cohortsearch" placeholder="Search cohorts" class="form-control mb-2">
<select id="sc-cohort" class="form-control mb-3"><option value="">Select a cohort</option><?php foreach($cohorts as $cid=>$name) { ?><option value="<?=$cid?>"><?=s($name)?></option><?php } ?></select>
<div id="sc-members" hidden>
<div id="sc-count" class="mb-2" aria-live="polite"></div>
<label for="sc-search" class="sr-only">Search members</label><input id="sc-search" type="search" class="form-control mb-2" placeholder="Search by name or enrollment no.">
<div class="sc-table"><table class="table table-hover"><thead><tr><th><input type="checkbox" id="sc-all" aria-label="Select all matching eligible users"></th><th aria-sort="ascending"><button type="button" class="sc-sort" data-sort="name">Full Name ↑</button></th><th id="sc-usernameheading" hidden><button type="button" class="sc-sort" data-sort="username">Enrollment No. ↕</button></th><th>Status</th></tr></thead><tbody id="sc-rows"></tbody></table></div>
</div><div id="sc-message" role="status" aria-live="polite"></div>
<div class="sc-actions"><button id="sc-cancel" type="button" class="btn sc-cancel">Cancel</button> <button id="sc-submit" type="button" class="btn sc-submit" disabled>Enrol users (0)</button></div></div>
<?php echo $OUTPUT->footer();
