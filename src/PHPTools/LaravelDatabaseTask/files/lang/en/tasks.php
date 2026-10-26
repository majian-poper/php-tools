<?php

return [

    'title' => [],

    'inputs' => [],

    'input_types' => [
        'is_excluded' => 'Excluded',

        'number' => [
            'placeholder' => 'e.g., 42',
            'help_text' => 'Please enter a number.',

            'placeholder_multiple' => 'e.g., 12,234,3456',
            'help_text_multiple' => 'Please enter numbers separated by commas (,).',
        ],

        'select' => [
            'placeholder' => 'Please select ":label".',
            'help_text' => 'Please select ":label" from the options.',

            'placeholder_multiple' => 'Please select ":label".',
            'help_text_multiple' => 'Please select ":label" from the options, multiple selections allowed.',
        ],

        'datetime' => [
            'placeholder' => '',
            'help_text' => 'Please enter a date and time',
        ],

        'boolean' => [
            'placeholder' => '',
            'help_text' => 'Checking this will be treated as YES, unchecking as NO.',

            'true' => 'Yes',
            'false' => 'No',
        ],

        'file' => [
            'placeholder' => 'Please select a file.',
            'help_text' => 'Please upload a file for ":label".',
        ],
    ],

    'errors' => [
        'class_not_found' => 'Class [:class] was not found or does not implement the required interface.',
        'task_batchable_inputs_not_found' => 'No batchable inputs were found for the task.',
        'task_status_transition_failed' => 'Unable to transition the task to status [:status].',
        'task_result_save_failed' => 'Failed to save task validation results.',
        'task_output_save_failed' => 'Failed to save task output.',
        'task_validation_failed' => 'Task did not pass validation.',
    ],

];
