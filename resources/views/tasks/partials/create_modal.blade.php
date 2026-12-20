<div id="assignTaskModal" class="modal fade" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="{{ route('team-tasks.store') }}">
                @csrf
                <input type="hidden" name="week" value="{{ $weekStart->toDateString() }}">

                <div class="modal-header">
                    <h5 class="modal-title">Assign a task</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Employees</label>
                            <div class="d-flex gap-2">
                                <select id="assignUsers" name="user_ids[]" class="selectpicker form-control"
                                        data-live-search="true" data-actions-box="true" multiple required
                                        title="Choose one or more employees">
                                    @foreach($summary as $u)
                                        <option value="{{ $u->id }}" data-subtext="{{ $u->role }}">{{ $u->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <small class="text-muted">Each employee gets their own copy, so progress is tracked per person.</small>
                        </div>

                        <div class="col-md-8">
                            <label class="form-label" for="atTask">Task</label>
                            <input id="atTask" name="task" class="form-control" maxlength="255" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="atPriority">Priority</label>
                            <select id="atPriority" name="action_priority_id" class="form-select" required>
                                @foreach($actionPriorities as $p)
                                    <option value="{{ $p->id }}" {{ $p->id == 2 ? 'selected' : '' }}>{{ $p->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label" for="atStatus">Status</label>
                            <select id="atStatus" name="action_status_id" class="form-select" required>
                                @foreach($actionStatuses as $s)
                                    <option value="{{ $s->id }}" {{ $s->id == config('tasks.default_status_id') ? 'selected' : '' }}>{{ $s->status }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="atDate">Start</label>
                            <input type="date" id="atDate" name="date" class="form-control" value="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="atDue">Due</label>
                            <input type="date" id="atDue" name="due_date" class="form-control">
                        </div>

                        <div class="col-12">
                            <label class="form-label" for="atNotes">Notes</label>
                            <textarea id="atNotes" name="notes" class="form-control" rows="3" maxlength="2000" style="resize:none"></textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Assign task</button>
                </div>
            </form>
        </div>
    </div>
</div>
