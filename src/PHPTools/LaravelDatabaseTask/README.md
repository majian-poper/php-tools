# Laravel Database Task

持久化任务输入、验证结果、执行状态和输出，并通过 Laravel 队列执行任务，通过 Filament 管理任务。

## 要求与安装

- PHP `^8.4`
- Filament `^3.0`、`^4.0` 或 `^5.0`
- 文件输入输出需要 Spatie Media Library；异步任务需要可用的 Laravel queue、cache lock 和 batch repository。使用数据库 batch repository 时，需确保对应的批次表（默认 `job_batches`）已创建并迁移。

从 monorepo 安装：

```bash
composer require php-tools/packages
```

使用独立发布包时：

```bash
composer require php-tools/laravel-database-task
```

Service provider 由 Composer 自动发现。发布配置和迁移并执行迁移：

```bash
php artisan vendor:publish --tag=database-task-config
php artisan vendor:publish --tag=database-task-migrations
php artisan migrate
```

在 Filament Panel Provider 中注册插件：

```php
use Filament\Panel;
use PHPTools\LaravelDatabaseTask\DatabaseTaskPlugin;

public function panel(Panel $panel): Panel
{
    return $panel->plugins([
        DatabaseTaskPlugin::make(),
    ]);
}
```

插件注册任务类型列表和任务记录资源。任务列表默认只显示当前认证用户的记录；认证、审批权限及文件访问策略由应用负责配置。

## 配置与注册任务

在 `config/database-task.php` 中注册任务类：

```php
'tasks' => [
    'classes' => [
        \App\DatabaseTasks\CountTask::class,
    ],
],
```

不会自动扫描任务类。任务类必须实现 `TaskInterface`，并能无参实例化；任务类型列表会实例化任务读取标题。

| 配置 | 默认值 | 用途 |
| --- | --- | --- |
| `tasks.classes` | `[]` | Filament 中可创建的任务类 |
| `implementations` | 包内模型 | 替换任务、输入、输出、验证结果、文件及任务类型模型 |
| `queue.timeout` | `60` | Job 默认超时秒数 |
| `queue.tries` | `3` | Job 默认尝试次数 |
| `command.lock_ttl` | `60` | dispatcher command 的 cache lock 有效秒数 |
| `command.delay` | `5` | dispatcher 发现仍有待处理任务时，重新排队自身的延迟秒数 |

实现 `JobConfigurableTask` 可通过 `timeout()`、`tries()` 覆盖 Job 默认值。任务同时实现 `JobConfigurableTask` 和 `BatchableTask`，且 `shouldBeChained()` 返回 `true` 时，dispatcher 会将批次 Job 按 batch order 升序组成一个 Laravel batch chain；前一个 Job 成功后才会派发下一个。该行为用于验证和处理两个阶段。

插件也提供 `navigationSort()`、`navigationIcon()`、`filters()`、`modifyQueryUsing()`、`configTableUsing()` 和 `configInfolistUsing()` 配置入口。

## 任务实现

输入实现 `InputInterface`。以下示例使用内置 `AsNumber` 输入：

```php
namespace App\DatabaseTasks;

use PHPTools\LaravelDatabaseTask\Concerns\Input\AsNumber;
use PHPTools\LaravelDatabaseTask\Contracts\InputInterface;

class CountInput implements InputInterface
{
    use AsNumber;

    public function getLabel(): string
    {
        return 'Count';
    }
}
```

任务使用 `InteractsWithTask` 实现 `TaskInterface`：

```php
namespace App\DatabaseTasks;

use Illuminate\Support\Collection;
use PHPTools\LaravelDatabaseTask\Concerns\InteractsWithTask;
use PHPTools\LaravelDatabaseTask\Contracts\OutputInterface;
use PHPTools\LaravelDatabaseTask\Contracts\TaskInterface;
use PHPTools\LaravelDatabaseTask\Outputs\TextOutput;

class CountTask implements TaskInterface
{
    use InteractsWithTask;

    public static function getSupportInputs(): array
    {
        return [(new CountInput)->required()];
    }

    public function getTitle(): string
    {
        return 'Count task';
    }

    protected function handlePreview(Collection $filteredInputs): string
    {
        return 'The task will count to the requested value.';
    }

    protected function handleRun(Collection $filteredInputs): OutputInterface
    {
        $count = $filteredInputs->get('count_input')->getValue();

        return new TextOutput("Count: {$count}");
    }
}
```

`getSupportInputs()` 返回任务支持的输入。`InteractsWithTask` 按输入的 `getName()` 组织 `Collection`，并调用 `handlePreview()` 与 `handleRun()`。默认输入名为类短名的 snake_case；可通过自定义 `getName()` 和 `getLabel()` 覆盖。使用内置输入 trait 时，`required()` 会让表单将字段标记为必填；任务使用 `InteractsWithTask` 时，也会在校验或执行阶段检查必填输入。

内置输入类型：

| 类型 | 用法 |
| --- | --- |
| `AsNumber` | 整数或整数数组；`multiple()` 开启多值输入 |
| `AsBoolean` | 布尔值 |
| `AsSelect` | 使用 `asSelect($options)` 配置选项；`multiple()` 开启多选 |
| `AsDateTime` | 日期或日期时间 |
| `FileInput` | 文件输入；底层使用 `AsFile` |
| `ChunkInput` | 数值输入，可用于表达批次输入 |

表单根据 `InputType` 映射到内置 Filament 字段。自定义输入应复用现有 `InputType` 和对应的输入 trait；当前表单不支持新增 `InputType` 或自定义 Filament 字段组件。

## 验证

任务实现 `ValidatableTask` 后，验证方法返回：

- `null`：验证通过；
- `ValidationResultInterface`：验证未通过，结果会被持久化，任务在验证批次汇总时进入失败状态。

配合 `InteractsWithTask` 时实现 `handleValidate(Collection $filteredInputs): ?ValidationResultInterface`。通过时返回 `null`；失败时可返回内置 `ValidationResults\NormalResult`。抛出异常也会使任务失败。

未实现 `ValidatableTask` 的任务仍会经过验证调度阶段，但会跳过验证逻辑并进入 `VALIDATED`。

## 批处理

批处理任务同时实现 `BatchableTask`，并提供批次输入和输出合并逻辑。使用 `InteractsWithTask` 时，实现：

- `handleGetBatchableInputs(Collection $filteredInputs): iterable`：返回带正数 `batchOrder` 的输入；
- `handleMergeBatchableOutputs(Collection $batchableOutputs): OutputInterface`：合并批次输出。

输入 batch order `0` 表示共享输入；每个批处理 Job 按 batch order 升序读取共享输入和自身批次的输入。使用 `InteractsWithTask` 时，同名输入以当前批次的值优先，批处理输出也会按 batch order 升序传入合并逻辑。不使用该 trait 时，任务实现需自行处理重复输入名及输出顺序。最终合并输出使用 batch order `0` 保存。

dispatcher 按已保存的正数 batch order 去重并生成 Job。`BatchableTask` 必须至少有一个正数批次输入；没有时 dispatcher 会将任务标记为失败。`shouldBeChained()` 返回 `true` 时，批次 Job 在同一个 batch chain 中按序执行；任一 Job 最终失败后，后续链式 Job 不会继续，batch 的成功回调也不会派发汇总 Job。`ChunkInput` 可作为普通的批次输入，例如：

```php
(new ChunkInput)->value(100)->batchOrder(1);
```

普通任务不需要实现 `BatchableTask`：dispatcher 会生成一个 batch order `0` 的 Job，不会因没有输入而跳过。使用 `InteractsWithTask` 时，任务的必填输入会在校验或执行阶段检查。

## 状态与调度

任务状态按以下流程推进：

```text
CREATED -> VALIDATING -> VALIDATED -> REQUESTED -> READY -> PROCESSING -> PROCESSED
     \          \            \           \          \          \
      +----------+------------+-----------+----------+-----------> FAILED
```

创建页保存任务为 `CREATED`，并在提交事务后排队验证 dispatcher。验证结束且没有失败结果后变为 `VALIDATED`。Filament 的 Request 操作将其变为 `REQUESTED` 并派发 `TaskRequested` 事件。

本包不实现审批决策。应用完成审批后，应将任务转换到 `READY` 并启动处理 dispatcher；审批拒绝或后续流程由应用定义。处理 dispatcher 只领取 `READY` 且 `schedules_at` 为空或已到期的任务。处理完成后状态变为 `PROCESSED`；任务可从任一未完成状态转为 `FAILED`，`PROCESSED` 和 `FAILED` 是终态。

两个 dispatcher 命令可由 Laravel Scheduler 周期性调用：

```bash
php artisan task:dispatch-validate-job
php artisan task:dispatch-process-job
```

命令使用 cache lock 领取任务；验证和处理阶段派发的 Job 都需要 queue worker 执行。建议将两个命令加入应用调度，以便定期扫描新任务和已到期的计划任务。队列失败、worker 中断和任务副作用的重试策略需由应用结合自身业务处理。

模型的 `transitionTo(TaskStatus $status)` 会检查允许的状态转换，并以数据库当前状态匹配模型状态的条件更新防止过期实例覆盖状态；转换失败会抛出异常。`toFailedWithOutput()` 会在事务中转换为失败并保存失败输出。

## 输出与文件

- `TextOutput`：文本输出。
- `ArrayOutput`：数组输出，持久化为 JSON；`new ArrayOutput()` 表示空数组。
- `FileOutput`：文件输出；可在构造时传入文件路径和打开模式，默认模式为 `w+`。读取已有文件时传入 `r` 以避免截断；不传路径时，应在使用前设置有效的文件值。
- `NullOutput`：无输出。

```php
use PHPTools\LaravelDatabaseTask\Outputs\ArrayOutput;

return (new ArrayOutput)->value(['count' => 10]);
```

文件输入输出通过 Spatie Media Library 持久化。`FileInput` 接受 Livewire 临时上传文件或 `SplFileObject`；`FileOutput` 可通过文件对象方法写入内容。两者默认启用 `autoClean`，析构时会尝试删除对象持有的可写文件：`FileInput` 通常是临时副本；`FileOutput` 若以路径构造，该路径对应的文件也可能被删除。需要保留文件时调用 `autoClean(false)`，并自行负责清理。

`FileInput` 和 `FileOutput` 可通过 `filename()` 设置文件名，`getFilename()` 获取文件名；保存并恢复后仍保留该名称及扩展名。未指定时使用文件本身的名称。

输出可用 `expiresAt()` 设置有效期。Filament 详情页显示普通输入和最终普通输出；有验证结果时显示结果表，可在弹窗中查看格式化的 JSON，验证中每 5 秒刷新。过期的文件输出不提供下载操作。任务可通过 `showOutputs()` 隐藏详情页的输出区域。

## 事件

事件位于 `PHPTools\LaravelDatabaseTask\Events`：

| 事件 | 参数 |
| --- | --- |
| `TaskRequested` | `DatabaseTask`、nullable `Authenticatable` |
| `TaskDispatching`、`TaskDispatched` | `DatabaseTask`、目标 `TaskStatus` |
| `TaskDispatchFailed` | `DatabaseTask`、目标 `TaskStatus`、`Throwable` |
| `TaskValidating`、`TaskValidated` | `DatabaseTask`、batch order |
| `TaskValidateFailed` | `DatabaseTask`、batch order、`Throwable` |
| `TaskProcessing`、`TaskProcessed` | `DatabaseTask`、batch order |
| `TaskProcessFailed` | `DatabaseTask`、batch order、`Throwable` |
| `TaskMediaDownloading` | `DatabaseTaskInput` 或 `DatabaseTaskOutput`、nullable `Authenticatable` |

`TaskDispatched` 表示 dispatcher 已派发任务，不代表队列工作已完成。`TaskRequested` 由 Filament 的请求操作派发；若应用直接调用模型状态转换，应自行派发该事件（如需要）。

`TaskValidating`、`TaskValidated`、`TaskProcessing` 和 `TaskProcessed` 由各批次的验证或处理 Job 派发，汇总 Job 不派发这些事件。汇总失败时仍派发对应的失败事件。

## 本地化

本包提供 `en` 和 `ja` 翻译，可使用以下 tag 发布并按应用需要修改：

```bash
php artisan vendor:publish --tag=database-task-translations
```

任务标题和输入标签默认分别读取 `database-task::tasks.title.{task_name}` 与 `database-task::tasks.inputs.{input_name}.label`。

许可证：MIT。
