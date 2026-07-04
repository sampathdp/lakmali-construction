$(document).ready(function() {
    // Password visibility toggle
    $('.password-toggle').on('click', function() {
        const input = $(this).closest('.input-group').find('input');
        const icon = $(this);
        
        if (input.attr('type') === 'password') {
            input.attr('type', 'text');
            icon.removeClass('fa-eye').addClass('fa-eye-slash');
        } else {
            input.attr('type', 'password');
            icon.removeClass('fa-eye-slash').addClass('fa-eye');
        }
    });

    // Form submission
    $('#changePasswordForm').on('submit', function(e) {
        e.preventDefault();
        
        const btn = $('#submitBtn');
        const formData = new FormData(this);
        formData.append('action', 'change_password');

        // Basic client-side validation
        const nPass = formData.get('new_password');
        const cPass = formData.get('confirm_password');

        if (nPass.length < 6) {
            Swal.fire({
                icon: 'warning',
                title: 'Password Too Short',
                text: 'New password must be at least 6 characters long.',
                background: '#fff',
                color: '#2b3674'
            });
            return;
        }

        if (nPass !== cPass) {
            Swal.fire({
                icon: 'error',
                title: 'Mismatched Passwords',
                text: 'New password and confirmation do not match.',
                background: '#fff',
                color: '#2b3674'
            });
            return;
        }

        // Disable button and show loading
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Updating...');

        $.ajax({
            url: '../../Ajax/php/change_password.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(res) {
                if (res.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Password Updated!',
                        text: res.message,
                        timer: 3000,
                        showConfirmButton: false,
                        timerProgressBar: true,
                        background: '#fff',
                        color: '#2b3674'
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Update Failed',
                        text: res.message,
                        background: '#fff',
                        color: '#2b3674'
                    });
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Oops...',
                    text: 'Something went wrong. Please try again later.',
                    background: '#fff',
                    color: '#2b3674'
                });
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="fas fa-sync-alt me-2"></i>Update Password');
            }
        });
    });
});
