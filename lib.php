<?php
defined('MOODLE_INTERNAL') || die();
class enrol_smartcohort_plugin extends enrol_plugin {
    public function allow_enrol(stdClass $instance) { return true; }
    public function allow_unenrol(stdClass $instance) { return true; }
    public function allow_manage(stdClass $instance) { return true; }
    // Instances are provisioned on demand, not through the Add method menu.
    public function can_add_instance($courseid) { return false; }
    public function can_edit_instance($instance) { return false; }
    public function can_hide_show_instance($instance) {
        return has_capability('enrol/smartcohort:config', context_course::instance($instance->courseid));
    }
    public function can_delete_instance($instance) {
        return has_capability('enrol/smartcohort:config', context_course::instance($instance->courseid));
    }
    public function use_standard_editing_ui() { return false; }
    public function add_default_instance($course) { return null; }
    public function get_manual_enrol_button(course_enrolment_manager $manager) {
        global $PAGE;
        $course = $manager->get_course();
        $context = context_course::instance($course->id);
        if ($course->id == SITEID || !enrol_is_enabled('smartcohort') ||
                !has_capability('enrol/smartcohort:enrol', $context) ||
                !has_capability('moodle/course:viewparticipants', $context) ||
                !has_capability('moodle/role:assign', $context)) { return null; }
        $url = new moodle_url('/enrol/smartcohort/manage.php', ['id'=>$course->id]);
        $PAGE->requires->js(new moodle_url('/enrol/smartcohort/launcher.js'));
        $button = new enrol_user_button($url, get_string('enrolbutton','enrol_smartcohort'), 'get');
        $button->class .= ' smartcohort-launch';
        return $button;
    }
    // Call only after permission, session and selected-user validation on POST.
    public function ensure_instance($course) {
        global $DB;
        $factory = \core\lock\lock_config::get_lock_factory('enrol_smartcohort');
        $lock = $factory->get_lock('instance:'.$course->id, 10);
        if (!$lock) { throw new \RuntimeException('Unable to lock enrolment instance.'); }
        try {
            $instances = $DB->get_records('enrol', ['courseid'=>$course->id,'enrol'=>'smartcohort'], 'id ASC');
            foreach ($instances as $instance) {
                if ((int)$instance->status === ENROL_INSTANCE_ENABLED) { return $instance; }
            }
            if ($instances) { throw new \RuntimeException('Smart Cohort Enrolment is disabled in this course.'); }
            $id = parent::add_instance($course, ['status'=>ENROL_INSTANCE_ENABLED]);
            return $DB->get_record('enrol', ['id'=>$id], '*', MUST_EXIST);
        } finally { $lock->release(); }
    }
}
