@if(session('success') || session('warning') || session('error') || $errors->has('error'))
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const Toast = Swal.mixin({
            toast: true,
            position: "top-end",
            showConfirmButton: false,
            timer: 2500,
            timerProgressBar: true,
            customClass: {
                popup: 'shadow-sm border-0 rounded-3'
            },
            didOpen: (toast) => {
                toast.onmouseenter = Swal.stopTimer;
                toast.onmouseleave = Swal.resumeTimer;
            }
        });

        const successMsg = {{ Js::from((string) (session('success')), JSON_UNESCAPED_UNICODE) }};
        const warningMsg = {{ Js::from((string) (session('warning')), JSON_UNESCAPED_UNICODE) }};
        const errorMsg = {{ Js::from((string) (session('error') ?: $errors->first('error')), JSON_UNESCAPED_UNICODE) }};

        if (successMsg !== "") {
            Toast.fire({ icon: 'success', titleText: successMsg });
        }

        if (warningMsg !== "") {
            Toast.fire({ icon: 'warning', titleText: warningMsg });
        }
        
        if (errorMsg !== "") {
            Toast.fire({ icon: 'error', titleText: errorMsg });
        }
    });
</script>
@endif