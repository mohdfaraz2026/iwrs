<script>
  // DELETE ROW
  function deleteData(id) {
    Swal.fire({
      title: 'Are you sure?',
      text: "You won't be able to revert this!",
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#3085d6',
      cancelButtonColor: '#d33',
      confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
      if (result.isConfirmed) {
        Promise.resolve(window.part11CollectSignature ? window.part11CollectSignature() : null).then(function(signature) {
          if (!signature) {
            return;
          }

          $.ajax({
            url: "{{ admin_url('' . $page_route . '/delete') }}" + "/" + id,
            type: "DELETE",
            data: Object.assign({
              _token: "{{ csrf_token() }}"
            }, signature),
            success: function(data) {
              if (data.success == true) {
                Swal.fire('Deleted!', data.message || 'Your record has been deleted.', 'success').then(() => {
                  if ($('#row' + id).length) {
                    $('#row' + id).remove();
                  } else {
                    window.location.reload();
                  }
                });
              } else {
                Swal.fire('Error!', data.message || 'Failed to delete record.', 'error');
              }
            },
            error: function(xhr) {
              Swal.fire('Error!', xhr.responseJSON?.message || 'Something went wrong.', 'error');
            }
          });
        });
      }
    });
  }
</script>
