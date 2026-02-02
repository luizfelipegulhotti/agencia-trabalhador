// Gerenciamento de Usuários

// Carregar usuários ao abrir a aba
document.addEventListener('DOMContentLoaded', function() {
    carregarUsuarios();
});

// Carregar lista de usuários
async function carregarUsuarios() {
    try {
        const response = await fetch('../api/usuarios.php');
        const result = await response.json();
        
        if (result.success) {
            renderizarUsuarios(result.data);
        } else {
            alert('Erro ao carregar usuários: ' + result.message);
        }
    } catch (error) {
        console.error('Erro:', error);
        alert('Erro ao carregar usuários');
    }
}

// Renderizar tabela de usuários
function renderizarUsuarios(usuarios) {
    const tbody = document.getElementById('corpoTabelaUsuarios');
    tbody.innerHTML = '';
    
    if (usuarios.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align: center;">Nenhum usuário cadastrado</td></tr>';
        return;
    }
    
    usuarios.forEach(usuario => {
        const tr = document.createElement('tr');
        
        const tipoBadge = usuario.tipo === 'admin' 
            ? '<span style="background: #4CAF50; color: white; padding: 2px 8px; border-radius: 4px; font-size: 12px;">👑 Admin</span>'
            : '<span style="background: #2196F3; color: white; padding: 2px 8px; border-radius: 4px; font-size: 12px;">👤 Usuário</span>';
        
        const dataFormatada = new Date(usuario.criado_em).toLocaleDateString('pt-BR');
        
        tr.innerHTML = `
            <td>${usuario.id}</td>
            <td>${usuario.nome}</td>
            <td>${usuario.usuario}</td>
            <td>${tipoBadge}</td>
            <td>${dataFormatada}</td>
            <td>
                <button onclick="editarUsuario(${usuario.id})" class="btn btn-sm btn-edit">✏️ Editar</button>
                <button onclick="excluirUsuario(${usuario.id}, '${usuario.nome}')" class="btn btn-sm btn-delete">🗑️ Excluir</button>
            </td>
        `;
        
        tbody.appendChild(tr);
    });
}

// Abrir modal para novo usuário
function abrirModalUsuario() {
    document.getElementById('tituloModalUsuario').textContent = 'Adicionar Novo Usuário';
    document.getElementById('formUsuario').reset();
    document.getElementById('usuarioId').value = '';
    document.getElementById('usuarioSenha').required = true;
    document.getElementById('usuarioSenha').placeholder = 'Mínimo 6 caracteres';
    document.getElementById('senhaHint').style.display = 'none';
    document.getElementById('modalUsuario').style.display = 'block';
}

// Fechar modal
function fecharModalUsuario() {
    document.getElementById('modalUsuario').style.display = 'none';
}

// Editar usuário
async function editarUsuario(id) {
    try {
        const response = await fetch('../api/usuarios.php');
        const result = await response.json();
        
        if (result.success) {
            const usuario = result.data.find(u => u.id == id);
            
            if (usuario) {
                document.getElementById('tituloModalUsuario').textContent = 'Editar Usuário';
                document.getElementById('usuarioId').value = usuario.id;
                document.getElementById('usuarioNome').value = usuario.nome;
                document.getElementById('usuarioLogin').value = usuario.usuario;
                document.getElementById('usuarioTipo').value = usuario.tipo;
                document.getElementById('usuarioSenha').value = '';
                document.getElementById('usuarioSenha').required = false;
                document.getElementById('usuarioSenha').placeholder = 'Deixe em branco para não alterar';
                document.getElementById('senhaHint').style.display = 'block';
                document.getElementById('modalUsuario').style.display = 'block';
            }
        }
    } catch (error) {
        console.error('Erro:', error);
        alert('Erro ao carregar dados do usuário');
    }
}

// Excluir usuário
async function excluirUsuario(id, nome) {
    if (!confirm(`Tem certeza que deseja excluir o usuário "${nome}"?`)) {
        return;
    }
    
    try {
        const response = await fetch('../api/usuarios.php', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ id: id })
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert(result.message);
            carregarUsuarios();
        } else {
            alert('Erro: ' + result.message);
        }
    } catch (error) {
        console.error('Erro:', error);
        alert('Erro ao excluir usuário');
    }
}

// Submeter formulário de usuário
document.getElementById('formUsuario').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const id = document.getElementById('usuarioId').value;
    const nome = document.getElementById('usuarioNome').value;
    const usuario = document.getElementById('usuarioLogin').value;
    const senha = document.getElementById('usuarioSenha').value;
    const tipo = document.getElementById('usuarioTipo').value;
    
    // Validação
    if (senha && senha.length < 6) {
        alert('A senha deve ter no mínimo 6 caracteres');
        return;
    }
    
    const dados = {
        nome: nome,
        usuario: usuario,
        tipo: tipo
    };
    
    if (id) {
        dados.id = id;
    }
    
    if (senha) {
        dados.senha = senha;
    }
    
    console.log('Enviando dados:', dados);
    
    try {
        const method = id ? 'PUT' : 'POST';
        const response = await fetch('../api/usuarios.php', {
            method: method,
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(dados)
        });
        
        console.log('Response status:', response.status);
        console.log('Response headers:', response.headers);
        
        const text = await response.text();
        console.log('Response text:', text);
        
        let result;
        try {
            result = JSON.parse(text);
        } catch (e) {
            console.error('Erro ao fazer parse do JSON:', e);
            alert('Erro no servidor. Resposta: ' + text.substring(0, 200));
            return;
        }
        
        if (result.success) {
            alert(result.message);
            fecharModalUsuario();
            carregarUsuarios();
        } else {
            alert('Erro: ' + result.message);
        }
    } catch (error) {
        console.error('Erro completo:', error);
        alert('Erro ao salvar usuário: ' + error.message);
    }
});

// Fechar modal ao clicar fora
window.onclick = function(event) {
    const modal = document.getElementById('modalUsuario');
    if (event.target == modal) {
        fecharModalUsuario();
    }
}