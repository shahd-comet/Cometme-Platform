<div class="modal-header">
    <h4>Edit {{ $title }}</h4>
</div>

<form id="componentEditForm" data-type="{{ $type }}" data-id="{{ $item->id }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
<div class="modal-body">
    <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px;">

        <div>
            <label>Brand</label>
            <input type="text" class="form-control"
                name="brand"
                value="{{ $item->display_brand }}">
        </div>

        <div>
            <label>English Name</label>
            <input type="text" class="form-control"
                name="model"
                value="{{ $item->display_model }}">
        </div>

        <div>
            <label>Arabic Name</label>
            <input type="text" class="form-control"
                name="arabic_name"
                value="{{ $item->arabic_name }}"
                dir="rtl">
        </div>

        <div>
            <label>Serial Number</label>
            <input type="text" class="form-control"
                name="serial_number"
                value="{{ $item->serial_number }}">
        </div>

    </div>
</div>

    <div class="modal-footer">
        <button type="button" class="btn btn-secondary btn-back-to-list" data-type="{{ $type }}">
            Cancel
        </button>
        <button type="submit" class="btn btn-warning"><i class="fa fa-save"></i>
            Update
        </button>
    </div>
</form>

<script>

    // Back to the component list
    $(document).off('click', '.btn-back-to-list').on('click', '.btn-back-to-list', function () {

        let type = $(this).data('type');

        $.ajax({

            url: '/system-component/type/' + type,
            type: 'GET',

            beforeSend:function(){

                $('#componentModal .modal-content').html(`
                    <div class="text-center p-5">
                        <div class="spinner-border"></div>
                    </div>
                `);
            },

            success:function(response){

                $('#componentModal .modal-content').html(response);
            }
        });
    });


    // Update component
    $(document).off('submit', '#componentEditForm').on('submit', '#componentEditForm', function(e){

        e.preventDefault();
        let form = $(this);
        let type = form.data('type');
        let id = form.data('id');

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
        $.ajax({
            url: '/system-component/' + type + '/' + id,
            type: 'POST',
            data: form.serialize() + '&_method=PUT',

            success: function(response) {

                Swal.fire({
                    target: '#componentModal',
                    icon: 'success',
                    title: response.msg,
                    confirmButtonText: 'Okay!'
                }).then(function() {

                    $.ajax({
                        url: '/system-component/type/' + type,
                        type: 'GET',

                        success: function(html) {

                            $('#componentModal .modal-content').html(html);
                        },
                        error:function(){

                            Swal.fire({
                                target: '#componentModal',
                                icon:'error',
                                title:'Unable to reload component list.'
                            });
                        }
                    });
                });
            },

            error:function(xhr){

                Swal.fire({
                    target: '#componentModal',
                    icon:'error',
                    title: xhr.responseJSON?.message ?? 'Unable to update component.'
                });
            }
        });
    });
</script>