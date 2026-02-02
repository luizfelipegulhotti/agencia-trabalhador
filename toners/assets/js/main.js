document.addEventListener('DOMContentLoaded', function() {
    const loginForm = document.getElementById('loginForm');
    
    if(loginForm) {
        loginForm.addEventListener('submit', function(e) {
            const usuario = document.getElementById('usuario').value.trim();
            const senha = document.getElementById('senha').value;
            
            if(!usuario || !senha) {
                e.preventDefault();
                alert('Por favor, preencha todos os campos');
                return false;
            }
            
            // Validação adicional de caracteres perigosos
            const regex = /[<>'"]/;
            if(regex.test(usuario)) {
                e.preventDefault();
                alert('Caracteres inválidos detectados');
                return false;
            }
        });
    }
});