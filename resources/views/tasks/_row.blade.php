<li class="task-row workspace-row" data-task-card>
    @include('tasks._check')

    <div class="task-row-body">
        <x-task-detail-link :task="$task" :context="$onDashboard ? $displayQuery + $filterQuery + ['from' => 'tasks'] : []" class="task-title" />
        @include('tasks._meta', ['compact' => true])
    </div>
    <div class="task-actions row-tools">
        @include('tasks._row_actions', ['compact' => true])
    </div>
</li>
