// ============================================
// VARIÁVEIS GLOBAIS
// ============================================
let empresasSelecionadas = [];
const MAX_EMPRESAS = 10;

// ============================================
// FORMATAÇÃO DE CAMPOS
// ============================================

// Formatar CPF
document.getElementById('cpf').addEventListener('input', function(e) {
    let value = e.target.value.replace(/\D/g, '');
    
    if (value.length <= 11) {
        value = value.replace(/(\d{3})(\d)/, '$1.$2');
        value = value.replace(/(\d{3})(\d)/, '$1.$2');
        value = value.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
    }
    
    e.target.value = value;
});

// Preview da foto
document.getElementById('foto').addEventListener('change', function(e) {
    const file = e.target.files[0];
    const preview = document.getElementById('preview-foto');
    
    if (file) {
        // Validar tamanho (máx 2MB)
        if (file.size > 2 * 1024 * 1024) {
            showAlert('A foto deve ter no máximo 2MB', 'error');
            e.target.value = '';
            preview.innerHTML = '';
            return;
        }
        
        // Validar tipo
        if (!file.type.match('image/jpeg') && !file.type.match('image/png') && !file.type.match('image/jpg')) {
            showAlert('Apenas imagens JPG e PNG são permitidas', 'error');
            e.target.value = '';
            preview.innerHTML = '';
            return;
        }
        
        // Mostrar preview
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
        };
        reader.readAsDataURL(file);
    } else {
        preview.innerHTML = '';
    }
});

// ============================================
// MODAL DE EMPRESAS (ESTILO LINKEDIN)
// ============================================

// Mostrar/ocultar campos de experiência
document.getElementById('experiencia_profissional').addEventListener('change', function() {
    const camposExperiencia = document.getElementById('campos-experiencia');
    
    if (this.value === 'Sim') {
        camposExperiencia.style.display = 'block';
    } else {
        camposExperiencia.style.display = 'none';
        empresasSelecionadas = [];
        atualizarEmpresasSelecionadas();
    }
});

// Abrir modal ao clicar em "Adicionar Empresa"
document.getElementById('btn-adicionar-empresa').addEventListener('click', function() {
    if (empresasSelecionadas.length >= MAX_EMPRESAS) {
        showAlert(`Você pode adicionar no máximo ${MAX_EMPRESAS} empresas`, 'error');
        return;
    }
    
    document.getElementById('modal-empresas').style.display = 'flex';
    document.getElementById('pesquisa-empresa').focus();
});

// Fechar modal
document.getElementById('btn-fechar-modal').addEventListener('click', fecharModal);

document.getElementById('modal-empresas').addEventListener('click', function(e) {
    if (e.target === this) {
        fecharModal();
    }
});

function fecharModal() {
    document.getElementById('modal-empresas').style.display = 'none';
    document.getElementById('pesquisa-empresa').value = '';
    filtrarEmpresas('');
}

// Pesquisar empresas
document.getElementById('pesquisa-empresa').addEventListener('input', function() {
    filtrarEmpresas(this.value);
});

function filtrarEmpresas(termo) {
    const empresasLista = document.querySelectorAll('.empresa-item');
    let encontrados = 0;
    
    termo = termo.toLowerCase().trim();
    
    empresasLista.forEach(item => {
        const nome = item.dataset.empresa.toLowerCase();
        const cnpj = item.dataset.cnpj.toLowerCase();
        
        if (nome.includes(termo) || cnpj.includes(termo)) {
            item.style.display = 'block';
            encontrados++;
        } else {
            item.style.display = 'none';
        }
    });
    
    // Mostrar mensagem se não encontrou resultados
    let noResults = document.querySelector('.no-results');
    if (encontrados === 0) {
        if (!noResults) {
            noResults = document.createElement('div');
            noResults.className = 'no-results';
            noResults.innerHTML = '<p>🔍</p><p>Nenhuma empresa encontrada</p>';
            document.getElementById('empresas-lista').appendChild(noResults);
        }
    } else {
        if (noResults) {
            noResults.remove();
        }
    }
}

// Selecionar empresa
document.querySelectorAll('.empresa-item').forEach(item => {
    item.addEventListener('click', function() {
        const empresa = this.dataset.empresa;
        const cnpj = this.dataset.cnpj;
        
        // Verificar se já foi selecionada
        if (empresasSelecionadas.find(e => e.empresa === empresa)) {
            showAlert('Esta empresa já foi adicionada', 'error');
            return;
        }
        
        // Verificar limite
        if (empresasSelecionadas.length >= MAX_EMPRESAS) {
            showAlert(`Você pode adicionar no máximo ${MAX_EMPRESAS} empresas`, 'error');
            return;
        }
        
        // Adicionar empresa
        empresasSelecionadas.push({
            empresa: empresa,
            cnpj: cnpj,
            atividades: ''
        });
        
        atualizarEmpresasSelecionadas();
        fecharModal();
    });
});

// Atualizar lista de empresas selecionadas
function atualizarEmpresasSelecionadas() {
    const container = document.getElementById('empresas-selecionadas');
    
    if (empresasSelecionadas.length === 0) {
        container.innerHTML = '<p style="color: #999; text-align: center; padding: 20px;">Nenhuma empresa adicionada ainda</p>';
        return;
    }
    
    container.innerHTML = empresasSelecionadas.map((emp, index) => `
        <div class="empresa-selecionada" data-index="${index}">
            <div class="empresa-header-selected">
                <div class="empresa-info-selected">
                    <strong>${emp.empresa}</strong>
                    <small>CNPJ: ${emp.cnpj}</small>
                </div>
                <button type="button" class="btn-remover-empresa" onclick="removerEmpresa(${index})">
                    Remover
                </button>
            </div>
            <textarea 
                class="empresa-atividades-input" 
                placeholder="Descreva as atividades que você realizava nesta empresa..."
                onchange="atualizarAtividades(${index}, this.value)"
            >${emp.atividades}</textarea>
        </div>
    `).join('');
}

// Remover empresa
function removerEmpresa(index) {
    empresasSelecionadas.splice(index, 1);
    atualizarEmpresasSelecionadas();
}

// Atualizar atividades de uma empresa
function atualizarAtividades(index, atividades) {
    empresasSelecionadas[index].atividades = atividades;
}

// Expor funções globalmente
window.removerEmpresa = removerEmpresa;
window.atualizarAtividades = atualizarAtividades;

// ============================================
// VALIDAÇÕES
// ============================================

function validarCPF(cpf) {
    cpf = cpf.replace(/\D/g, '');
    
    if (cpf.length !== 11 || /^(\d)\1{10}$/.test(cpf)) {
        return false;
    }
    
    let soma = 0;
    let resto;
    
    for (let i = 1; i <= 9; i++) {
        soma += parseInt(cpf.substring(i - 1, i)) * (11 - i);
    }
    
    resto = (soma * 10) % 11;
    if (resto === 10 || resto === 11) resto = 0;
    if (resto !== parseInt(cpf.substring(9, 10))) return false;
    
    soma = 0;
    for (let i = 1; i <= 10; i++) {
        soma += parseInt(cpf.substring(i - 1, i)) * (12 - i);
    }
    
    resto = (soma * 10) % 11;
    if (resto === 10 || resto === 11) resto = 0;
    if (resto !== parseInt(cpf.substring(10, 11))) return false;
    
    return true;
}

function validarEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function validarIdade(dataNascimento) {
    const hoje = new Date();
    const nascimento = new Date(dataNascimento);
    let idade = hoje.getFullYear() - nascimento.getFullYear();
    const mes = hoje.getMonth() - nascimento.getMonth();
    
    if (mes < 0 || (mes === 0 && hoje.getDate() < nascimento.getDate())) {
        idade--;
    }
    
    return idade >= 14; // Idade mínima para trabalhar
}

// ============================================
// EXIBIR ALERTAS
// ============================================

function showAlert(message, type = 'error') {
    const container = document.getElementById('alert-container');
    const alert = document.createElement('div');
    alert.className = `alert alert-${type}`;
    alert.textContent = message;
    
    container.innerHTML = '';
    container.appendChild(alert);
    
    // Scroll para o topo
    window.scrollTo({ top: 0, behavior: 'smooth' });
    
    // Auto-remover após 5 segundos
    setTimeout(() => {
        alert.remove();
    }, 5000);
}

// ============================================
// ENVIO DO FORMULÁRIO
// ============================================

document.getElementById('curriculoForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const btnEnviar = document.getElementById('btnEnviar');
    const formData = new FormData(this);
    
    // Validações
    const email = document.getElementById('email').value;
    const senha = document.getElementById('senha').value;
    const confirmaSenha = document.getElementById('confirma_senha').value;
    const cpf = document.getElementById('cpf').value;
    const dataNascimento = document.getElementById('data_nascimento').value;
    
    // Validar email
    if (!validarEmail(email)) {
        showAlert('E-mail inválido', 'error');
        return;
    }
    
    // Validar senhas
    if (senha !== confirmaSenha) {
        showAlert('As senhas não coincidem', 'error');
        return;
    }
    
    if (senha.length < 6) {
        showAlert('A senha deve ter no mínimo 6 caracteres', 'error');
        return;
    }
    
    // Validar CPF
    if (!validarCPF(cpf)) {
        showAlert('CPF inválido', 'error');
        return;
    }
    
    // Validar idade
    if (!validarIdade(dataNascimento)) {
        showAlert('Você deve ter no mínimo 14 anos', 'error');
        return;
    }
    
    // Validar empresas se tem experiência
    const temExperiencia = document.getElementById('experiencia_profissional').value;
    if (temExperiencia === 'Sim') {
        if (empresasSelecionadas.length === 0) {
            showAlert('Adicione pelo menos uma empresa onde você trabalhou', 'error');
            return;
        }
        
        // Validar se todas as empresas têm atividades descritas
        for (let i = 0; i < empresasSelecionadas.length; i++) {
            if (!empresasSelecionadas[i].atividades.trim()) {
                showAlert(`Descreva as atividades realizadas na empresa ${empresasSelecionadas[i].empresa}`, 'error');
                return;
            }
        }
        
        // Adicionar empresas ao FormData como JSON
        formData.append('empresas_json', JSON.stringify(empresasSelecionadas));
    }
    
    // Desabilitar botão e mostrar loading
    btnEnviar.disabled = true;
    btnEnviar.classList.add('loading');
    btnEnviar.textContent = 'Enviando...';
    
    try {
        const response = await fetch('api/curriculo.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            showAlert(result.message, 'success');
            
            // Redirecionar após 2 segundos
            setTimeout(() => {
                window.location.href = 'index.php';
            }, 2000);
        } else {
            showAlert(result.message || 'Erro ao cadastrar currículo', 'error');
            btnEnviar.disabled = false;
            btnEnviar.classList.remove('loading');
            btnEnviar.textContent = 'Salvar e Enviar';
        }
        
    } catch (error) {
        console.error('Erro:', error);
        showAlert('Erro ao enviar formulário. Tente novamente.', 'error');
        btnEnviar.disabled = false;
        btnEnviar.classList.remove('loading');
        btnEnviar.textContent = 'Salvar e Enviar';
    }
});

// ============================================
// VALIDAÇÃO EM TEMPO REAL
// ============================================

document.getElementById('cpf').addEventListener('blur', function() {
    if (this.value && !validarCPF(this.value)) {
        this.classList.add('invalid');
        this.classList.remove('valid');
    } else if (this.value) {
        this.classList.add('valid');
        this.classList.remove('invalid');
    }
});

document.getElementById('email').addEventListener('blur', function() {
    if (this.value && !validarEmail(this.value)) {
        this.classList.add('invalid');
        this.classList.remove('valid');
    } else if (this.value) {
        this.classList.add('valid');
        this.classList.remove('invalid');
    }
});

document.getElementById('confirma_senha').addEventListener('input', function() {
    const senha = document.getElementById('senha').value;
    
    if (this.value && this.value !== senha) {
        this.classList.add('invalid');
        this.classList.remove('valid');
    } else if (this.value) {
        this.classList.add('valid');
        this.classList.remove('invalid');
    }
});;