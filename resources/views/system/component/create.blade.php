<style>
    .swal2-container {
        z-index: 99999 !important;
    }
</style>

<div class="modal-header">
    <h4>Add {{ $title }}</h4>
</div>

<form id="componentCreateForm" data-type="{{ $type }}">
    @csrf
    <div class="modal-body">
    <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px;">

        <div >
            <label>Brand</label>
            <input type="text" class="form-control" name="brand">
        </div>

        <div>
            <label>Model</label>
            <input type="text" class="form-control" name="model">
        </div>

        <div>
            <label>Arabic Name</label>
            <input type="text" class="form-control"
                name="arabic_name" dir="rtl">
        </div>

        <div>
            <label>Serial Number</label>
            <input type="text" class="form-control" name="serial_number">
        </div>

    </div>
</div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary btn-back-to-list" data-type="{{ $type }}">
            Cancel
        </button>
        <button type="submit" class="btn btn-success">Save</button>
    </div>
</form>

<script>

    // Baxk to the first modal "list"
    $(document).on('click', '.btn-back-to-list', function(){

        let type = $(this).data('type');

        $.ajax({

            url: '/system-component/type/' + type,
            type:'GET',
            success:function(response){

                $('#componentModal .modal-content').html(response);
            }
        });
    });

    // Creation form
    $(document).on('submit', '#componentCreateForm', function(e){

        e.preventDefault();
        let form = $(this);
        let type = form.data('type');

        $.ajax({
            url: '/system-component/' + type,
            type: 'POST',
            data: form.serialize(),
            success:function(response) {

                Swal.fire({
                    icon: 'success',
                    title: response.message,
                    showDenyButton: false,
                    showCancelButton: false,
                    confirmButtonText: 'Okay!',
                        customClass: {
                            container: 'swal-container-top'
                        }
                }).then((result) => {
                    // hide modal
                    $('#componentModal').modal('hide');
                    // reload page data
                    location.reload();
                });
            },

            error:function(xhr) {

                if(xhr.status === 422) { 
                    Swal.fire({
                        icon:'error',
                        title: xhr.responseJSON.message,
                        showDenyButton:false,
                        showCancelButton:false,
                        confirmButtonText:'Okay!',
                        customClass: {
                            container: 'swal-container-top'
                        }
                    });
                }
            }
        });
    });

</script>