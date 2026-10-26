<?php

return [

    'title' => [],

    'inputs' => [],

    'input_types' => [
        'is_excluded' => '対象外になる',

        'number' => [
            'placeholder' => '例: 42',
            'help_text' => '半角数字を入力してください。',

            'placeholder_multiple' => '例: 12,234,3456',
            'help_text_multiple' => '半角数字をカンマ（,）区切りで入力してください。',
        ],

        'select' => [
            'placeholder' => '「:label」を選択してください。',
            'help_text' => 'オプションから「:label」を選択してください。',

            'placeholder_multiple' => '「:label」を選択してください。',
            'help_text_multiple' => 'オプションから「:label」を選択してください、複数選択可能です。',
        ],

        'datetime' => [
            'placeholder' => '',
            'help_text' => '日付と時間を入力してください',
        ],

        'boolean' => [
            'placeholder' => '',
            'help_text' => 'チェックを入れると「はい」、外すと「いいえ」として扱われます。',

            'true' => 'はい',
            'false' => 'いいえ',
        ],

        'file' => [
            'placeholder' => 'ファイルを選択してください。',
            'help_text' => '「:label」用のファイルをアップロードしてください。',
        ],
    ],

    'errors' => [
        'class_not_found' => 'クラス「:class」が見つからないか、必要なインターフェースを実装していません。',
        'task_batchable_inputs_not_found' => 'タスクのバッチ入力が見つかりません。',
        'task_status_transition_failed' => 'タスクのステータスを「:status」に変更できませんでした。',
        'task_result_save_failed' => 'タスクの検証結果を保存できませんでした。',
        'task_output_save_failed' => 'タスクの出力を保存できませんでした。',
        'task_validation_failed' => 'タスクは検証を通過できませんでした。',
    ],

];
