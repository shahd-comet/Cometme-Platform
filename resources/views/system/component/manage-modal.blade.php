<div class="modal-header">
    <h4>{{ $title }}</h4>
    <button class="btn-close" data-bs-dismiss="modal">
    </button>
</div>

<div class="modal-body">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <button class="btn btn-success btn-add-component" data-type="{{ $type }}">
            <i class="fa fa-plus"></i> Add {{ $title }}
        </button>

        <input type="text" class="form-control" id="modalComponentSearch" placeholder="Search..." style="width: 300px;">
    </div>

    <table class="table table-hover" id="componentTable">
        <thead>
        <tr>
            <th>English Name</th>
            <th>Arabic Name</th>
            <th>Brand</th>
            <th>Serial Number</th>
            <th>Actions</th>
        </tr>
        </thead>
        <tbody>
            @forelse($items as $item)
                <tr>
                    <td>{{ $item->display_model }}</td>
                    <td>{{ $item->arabic_name }}</td>
                    <td>{{ $item->display_brand }}</td>
                    <td>{{ $item->serial_number }}</td>
                    <td>
                        <button class="btn btn-sm btn-warning btn-edit-component"
                            data-id="{{ $item->id }}" data-type="{{ $type }}">
                            <i class="fa fa-edit"></i>
                            Edit
                        </button>

                        @if(Auth::guard('user')->user()->user_type_id == 1 ||
                        Auth::guard('user')->user()->user_type_id == 2)
                        <button class="btn btn-sm btn-danger btn-delete-component"
                            data-id="{{ $item->id }}" data-type="{{ $type }}">
                            <i class="fa fa-trash"></i>
                            Delete
                        </button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">No records found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<script>
    (function () {
        const modal = $('#componentModal');

        function loadModal(url) {
            modal.find('.modal-content').html(
                '<div class="text-center p-5"><div class="spinner-border"></div></div>'
            );

            $.get(url)
                .done(function (html) { modal.find('.modal-content').html(html); })
                .fail(function (xhr) { showAjaxErrors(xhr, 'Unable to load.'); });
        }

        // search
        $('#modalComponentSearch').on('keyup', function () {
            const value = $(this).val().toLowerCase();

            $('#componentTable tbody tr').each(function () {
                $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
            });
        });

        // add
        $('.btn-add-component').on('click', function () {
            loadModal('/system-component/' + $(this).data('type') + '/create');
        });

        // edit
        $('.btn-edit-component').on('click', function () {
            loadModal('/system-component/' + $(this).data('type') + '/' + $(this).data('id') + '/edit');
        });

        // delete
        $('.btn-delete-component').on('click', function () {
            const id = $(this).data('id');
            const type = $(this).data('type');

            Swal.fire({
                target: '#componentModal',
                icon: 'warning',
                title: 'Are you sure?',
                text: 'This component will be archived.',
                showCancelButton: true,
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel'
            }).then(function (result) {
                if (!result.isConfirmed) return;

                $.ajax({
                    url: '/system-component/' + type + '/' + id,
                    type: 'POST',
                    data: { _method: 'DELETE', _token: '{{ csrf_token() }}' },

                    success: function (response) {
                        Swal.fire({
                            target: '#componentModal',
                            icon: 'success',
                            title: response.message,
                            confirmButtonText: 'Okay!'
                        }).then(function () {
                            location.reload();
                        });
                    },

                    error: function (xhr) {
                        showAjaxErrors(xhr, 'Unable to delete component.');
                    }
                });
            });
        });
    })();
</script>