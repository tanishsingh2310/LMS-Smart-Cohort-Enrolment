<?php
defined('MOODLE_INTERNAL') || die();
$capabilities = [];
foreach (['config','enrol','manage','unenrol'] as $action) {
    $capabilities['enrol/smartcohort:'.$action] = [
        'riskbitmask'=>RISK_PERSONAL | RISK_SPAM,
        'captype'=>'write', 'contextlevel'=>CONTEXT_COURSE,
        'archetypes'=>['manager'=>CAP_ALLOW,'editingteacher'=>CAP_ALLOW],
    ];
}
