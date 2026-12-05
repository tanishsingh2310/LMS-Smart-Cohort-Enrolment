<?php
namespace enrol_smartcohort\local;
defined('MOODLE_INTERNAL') || die();

/** Shared authorisation for the launcher, list and enrolment actions. */
final class access {
    public static function can_open(\context_course $context): bool {
        return has_capability('enrol/smartcohort:enrol', $context)
            && has_capability('moodle/course:viewparticipants', $context);
    }

    /** Course-level cohort visibility is recognised, but only within its ancestors. */
    public static function can_view_cohort(\stdClass $cohort, \context_course $course, \context $owner): bool {
        if ((int)$cohort->contextid !== (int)$owner->id ||
                !in_array((int)$owner->id, array_map('intval', $course->get_parent_context_ids(true)), true) ||
                !self::can_open($course)) {
            return false;
        }
        if (!$cohort->visible) {
            return has_capability('moodle/cohort:manage', $owner);
        }
        return has_any_capability(['moodle/cohort:view', 'moodle/cohort:manage'], $course)
            || has_any_capability(['moodle/cohort:view', 'moodle/cohort:manage'], $owner);
    }

    /** Native assignment rules remain authoritative for all writes. */
    public static function assignable_roles(\context_course $context): array {
        if (!self::can_open($context) || !has_capability('moodle/role:assign', $context)) {
            return [];
        }
        return get_assignable_roles($context, ROLENAME_ORIGINAL);
    }
}
