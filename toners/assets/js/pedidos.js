// Carregar pedidos ao iniciar
document.addEventListener('DOMContentLoaded', function() {
    carregarPedidos();
});

// ========================================
// CARREGAR PEDIDOS
// ========================================
async function carregarPedidos() {
    try {
        const response = await fetch('../api/pedidos.php?action=meus-pedidos');
        const result = await response.json();
        
        if (result.success) {
            renderizarPedidos(result.data);
        } else {
            alert('Erro ao carregar pedidos: ' + result.message);
        }
    } catch (error) {
        console.error('Erro:', error);
        alert('Erro ao carregar pedidos');
    }
}

// ========================================
// RENDERIZAR LISTA DE PEDIDOS
// ========================================
function renderizarPedidos(pedidos) {
    const container = document.getElementById('pedidosList');
    
    if (pedidos.length === 0) {
        container.innerHTML = `
            <div class="empty-state">
                <div class="empty-state-icon">📦</div>
                <p>Você ainda não fez nenhum pedido</p>
                <p style="font-size: 14px; margin-top: 10px;">Use o formulário ao lado para criar seu primeiro pedido!</p>
            </div>
        `;
        return;
    }
    
    container.innerHTML = '';
    
    pedidos.forEach(pedido => {
        const div = document.createElement('div');
        div.className = 'pedido-item';
        
        const statusTexto = {
            'aguardando': '⏳ Aguardando',
            'em_andamento': '🔄 Em Andamento',
            'entregue': '✅ Entregue',
            'cancelado': '❌ Cancelado'
        };
        
        const tipoIcon = pedido.tipo_item === 'toner' ? '🖨️' : '🎨';
        const dataFormatada = new Date(pedido.criado_em).toLocaleString('pt-BR');
        
        // Verificar se pode editar/cancelar
        const podeEditar = pedido.status === 'aguardando' || pedido.status === 'em_andamento';
        const podeCancelar = pedido.status !== 'entregue' && pedido.status !== 'cancelado';
        
        div.innerHTML = `
            <div class="pedido-header">
                <span class="pedido-id">#${pedido.id}</span>
                <span class="status-badge status-${pedido.status}">${statusTexto[pedido.status]}</span>
            </div>
            <div class="pedido-info">
                <p><strong>${tipoIcon} Tipo:</strong> ${pedido.tipo_item === 'toner' ? 'Toner' : 'Tinta'}</p>
                <p><strong>🏷️ Marca:</strong> ${pedido.marca}</p>
                <p><strong>📦 Modelo:</strong> ${pedido.modelo}</p>
                <p><strong>🔢 Quantidade:</strong> ${pedido.quantidade}</p>
                <p><strong>📍 Local:</strong> ${pedido.local_solicitante}</p>
                ${pedido.descricao ? `<p><strong>📝 Obs:</strong> ${pedido.descricao}</p>` : ''}
                <p style="font-size: 12px; color: #999; margin-top: 10px;">📅 ${dataFormatada}</p>
            </div>
            <div class="pedido-actions">
                ${podeEditar ? `<button class="btn-edit" onclick="abrirModalEditar(${pedido.id})">✏️ Editar</button>` : ''}
                ${podeCancelar ? `<button class="btn-cancel" onclick="cancelarPedido(${pedido.id})">🗑️ Cancelar</button>` : ''}
            </div>
        `;
        
        container.appendChild(div);
    });
}

// ========================================
// CRIAR NOVO PEDIDO
// ========================================
document.getElementById('formNovoPedido').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const dados = {
        tipo_item: document.getElementById('tipoItem').value,
        marca: document.getElementById('marca').value,
        modelo: document.getElementById('modelo').value,
        quantidade: parseInt(document.getElementById('quantidade').value),
        local_solicitante: document.getElementById('localSolicitante').value,
        descricao: document.getElementById('descricao').value
    };
    
    try {
        const response = await fetch('../api/pedidos.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(dados)
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert('✅ ' + result.message);
            this.reset();
            carregarPedidos();
        } else {
            alert('❌ Erro: ' + result.message);
        }
    } catch (error) {
        console.error('Erro:', error);
        alert('❌ Erro ao criar pedido');
    }
});

// ========================================
// ABRIR MODAL DE EDIÇÃO
// ========================================
async function abrirModalEditar(id) {
    try {
        const response = await fetch('../api/pedidos.php?action=meus-pedidos');
        const result = await response.json();
        
        if (result.success) {
            const pedido = result.data.find(p => p.id == id);
            
            if (pedido) {
                document.getElementById('editPedidoId').value = pedido.id;
                document.getElementById('editTipoItem').value = pedido.tipo_item;
                document.getElementById('editMarca').value = pedido.marca;
                document.getElementById('editModelo').value = pedido.modelo;
                document.getElementById('editQuantidade').value = pedido.quantidade;
                document.getElementById('editLocal').value = pedido.local_solicitante;
                document.getElementById('editDescricao').value = pedido.descricao || '';
                
                document.getElementById('modalEditarPedido').style.display = 'block';
            }
        }
    } catch (error) {
        console.error('Erro:', error);
        alert('Erro ao carregar dados do pedido');
    }
}

// ========================================
// FECHAR MODAL
// ========================================
function fecharModalEditar() {
    document.getElementById('modalEditarPedido').style.display = 'none';
}

// Fechar modal ao clicar fora
window.onclick = function(event) {
    const modal = document.getElementById('modalEditarPedido');
    if (event.target == modal) {
        fecharModalEditar();
    }
}

// ========================================
// SALVAR EDIÇÃO
// ========================================
document.getElementById('formEditarPedido').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const dados = {
        id: document.getElementById('editPedidoId').value,
        tipo_item: document.getElementById('editTipoItem').value,
        marca: document.getElementById('editMarca').value,
        modelo: document.getElementById('editModelo').value,
        quantidade: parseInt(document.getElementById('editQuantidade').value),
        local_solicitante: document.getElementById('editLocal').value,
        descricao: document.getElementById('editDescricao').value
    };
    
    try {
        const response = await fetch('../api/pedidos.php', {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(dados)
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert('✅ ' + result.message);
            fecharModalEditar();
            carregarPedidos();
        } else {
            alert('❌ Erro: ' + result.message);
        }
    } catch (error) {
        console.error('Erro:', error);
        alert('❌ Erro ao atualizar pedido');
    }
});

// ========================================
// CANCELAR PEDIDO
// ========================================
async function cancelarPedido(id) {
    if (!confirm('🗑️ Tem certeza que deseja cancelar este pedido?')) {
        return;
    }
    
    try {
        const response = await fetch('../api/pedidos.php', {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id })
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert('✅ ' + result.message);
            carregarPedidos();
        } else {
            alert('❌ Erro: ' + result.message);
        }
    } catch (error) {
        console.error('Erro:', error);
        alert('❌ Erro ao cancelar pedido');
    }
}