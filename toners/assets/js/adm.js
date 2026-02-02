// ===== CONFIGURAÇÃO DA API =====
const API_BASE = '../api/';

// ===== VARIÁVEIS GLOBAIS =====
let estoque = [];
let retiradas = [];
let setores = [];
let defeitos = [];
let quantidadeRetiradaAtual = 1;
let quantidadeMaximaDisponivel = 999;
let scannerAtivoCadastro = false;
let scannerAtivoRetirada = false;

// ===== FUNÇÕES DE API =====
async function apiRequest(endpoint, method = 'GET', data = null) {
    try {
        const options = {
            method: method,
            headers: {
                'Content-Type': 'application/json'
            }
        };
        
        if(data && method !== 'GET') {
            options.body = JSON.stringify(data);
        }
        
        const response = await fetch(API_BASE + endpoint, options);
        const result = await response.json();
        
        if(!result.success) {
            throw new Error(result.error || 'Erro na requisição');
        }
        
        return result;
    } catch(error) {
        console.error('Erro na API:', error);
        alert('❌ ' + error.message);
        throw error;
    }
}

// ===== CARREGAR DADOS DO BANCO =====
async function carregarDados() {
    try {
        // Carregar insumos
        const resInsumos = await apiRequest('insumos.php');
        estoque = resInsumos.data;
        
        // Carregar retiradas
        const resRetiradas = await apiRequest('retiradas.php');
        retiradas = resRetiradas.data;
        
        // Carregar setores
        const resSetores = await apiRequest('setores.php');
        setores = resSetores.data;
        
        // Carregar defeitos
        const resDefeitos = await apiRequest('defeitos.php');
        defeitos = resDefeitos.data;
        
        atualizarInterface();
    } catch(error) {
        console.error('Erro ao carregar dados:', error);
    }
}

// Função obsoleta - não precisa mais salvar no localStorage
function salvarDados() {
    // Removido - agora salva no banco via API
}

// ===== CADASTRO DE INSUMO =====
document.getElementById('formCadastro').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const codigoBarras = document.getElementById('codigoBarras').value.trim();
    const tipo = document.getElementById('tipo').value;
    const marca = document.getElementById('marca').value;
    const modelo = document.getElementById('modelo').value;
    const quantidade = parseInt(document.getElementById('quantidade').value);
    const estoqueMinimo = parseInt(document.getElementById('estoqueMinimo').value);
    const descricao = document.getElementById('descricaoProduto').value || '';
    
    const fileInput = document.getElementById('foto');
    const file = fileInput.files[0];
    
    let imagemBase64 = null;
    
    if(file) {
        imagemBase64 = await new Promise((resolve) => {
            const reader = new FileReader();
            reader.onload = (e) => resolve(e.target.result);
            reader.readAsDataURL(file);
        });
    }
    
    try {
        await apiRequest('insumos.php', 'POST', {
            codigo_barras: codigoBarras,
            tipo: tipo,
            marca: marca,
            modelo: modelo,
            quantidade: quantidade,
            estoque_minimo: estoqueMinimo,
            descricao: descricao,
            imagem: imagemBase64
        });
        
        alert('✅ Item cadastrado com sucesso!');
        document.getElementById('formCadastro').reset();
        document.getElementById('previewCadastro').style.display = 'none';
        await carregarDados();
    } catch(error) {
        // Erro já tratado na apiRequest
    }
});

// ===== REGISTRAR RETIRADA =====
document.getElementById('formRetirada').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const itemId = parseInt(document.getElementById('itemRetirada').value);
    const quantidade = quantidadeRetiradaAtual;
    const nome = document.getElementById('nomeResponsavel').value;
    const setorId = parseInt(document.getElementById('setorRetirada').value);
    const data = document.getElementById('dataRetirada').value;
    
    if(!itemId || !setorId) {
        alert('❌ Selecione o item e o setor!');
        return;
    }
    
    try {
        await apiRequest('retiradas.php', 'POST', {
            insumo_id: itemId,
            quantidade: quantidade,
            responsavel: nome,
            setor_id: setorId,
            data_retirada: data
        });
        
        alert('✅ Retirada registrada com sucesso!');
        this.reset();
        document.getElementById('codigoBarrasRetirada').value = '';
        quantidadeRetiradaAtual = 1;
        document.getElementById('quantidadeRetirada').textContent = quantidadeRetiradaAtual;
        definirDataAtual();
        await carregarDados();
    } catch(error) {
        // Erro já tratado
    }
});

// ===== EXCLUIR ITEM =====
async function excluirItem(id) {
    if(!confirm('Tem certeza que deseja excluir este item?')) return;
    
    try {
        await apiRequest('insumos.php', 'DELETE', { id: id });
        alert('✅ Item excluído com sucesso!');
        await carregarDados();
    } catch(error) {
        // Erro já tratado
    }
}

// ===== GERENCIAR SETORES =====
document.getElementById('formSetor').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const nomeSetor = document.getElementById('nomeSetor').value;
    
    try {
        await apiRequest('setores.php', 'POST', { nome: nomeSetor });
        alert('✅ Setor adicionado com sucesso!');
        this.reset();
        await carregarDados();
    } catch(error) {
        // Erro já tratado
    }
});

async function excluirSetor(id) {
    if(!confirm('Tem certeza que deseja excluir este setor?')) return;
    
    try {
        await apiRequest('setores.php', 'DELETE', { id: id });
        alert('✅ Setor excluído com sucesso!');
        await carregarDados();
    } catch(error) {
        // Erro já tratado
    }
}

// ===== GERENCIAR DEFEITOS =====
document.getElementById('formDefeito').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const tipo = document.getElementById('tipoDefeito').value;
    const marca = document.getElementById('marcaDefeito').value;
    const modelo = document.getElementById('modeloDefeito').value;
    const setorId = parseInt(document.getElementById('setorDefeito').value);
    const status = document.getElementById('statusDefeito').value;
    const descricao = document.getElementById('descricaoDefeito').value;
    
    // Buscar insumo correspondente
    const insumo = estoque.find(i => 
        i.tipo === tipo && 
        i.marca === marca && 
        i.modelo === modelo
    );
    
    if(!insumo) {
        alert('❌ Insumo não encontrado no estoque!');
        return;
    }
    
    try {
        await apiRequest('defeitos.php', 'POST', {
            insumo_id: insumo.id,
            setor_id: setorId,
            status: status,
            descricao: descricao
        });
        
        alert('⚠️ Defeito registrado com sucesso!');
        this.reset();
        await carregarDados();
    } catch(error) {
        // Erro já tratado
    }
});

async function alterarStatus(id, novoStatus) {
    try {
        await apiRequest('defeitos.php', 'PUT', {
            id: id,
            status: novoStatus
        });
        await carregarDados();
    } catch(error) {
        // Erro já tratado
    }
}

async function excluirDefeito(id) {
    if(!confirm('Tem certeza que deseja remover este registro de defeito?')) return;
    
    try {
        await apiRequest('defeitos.php', 'DELETE', { id: id });
        alert('✅ Defeito excluído com sucesso!');
        await carregarDados();
    } catch(error) {
        // Erro já tratado
    }
}

// ===== ATUALIZAR INTERFACE =====
function atualizarInterface() {
    atualizarEstoque();
    atualizarSelectItens();
    atualizarSelectSetores();
    atualizarSelectSetoresDefeito();
    atualizarRelatorio();
    atualizarListaSetores();
    atualizarListaDefeitos();
    definirDataAtual();
}

function atualizarEstoque() {
    const grid = document.getElementById('listaEstoque');
    grid.innerHTML = '';

    estoque.forEach(item => {
        const isLowStock = item.quantidade < item.estoque_minimo;
        const card = document.createElement('div');
        card.className = `card ${isLowStock ? 'low-stock' : ''}`;
        
        card.innerHTML = `
            ${item.imagem ? `<img src="${item.imagem}" class="card-image" alt="${item.modelo}">` : '<div class="card-image"></div>'}
            <div class="card-title">${item.tipo}: ${item.marca}</div>
            <div class="card-info">📦 Modelo: ${item.modelo}</div>
            <div class="card-info">🔢 Código: ${item.codigo_barras}</div>
            ${item.descricao ? `<div class="card-info" style="margin-top: 10px; font-style: italic; color: #495057;">📝 ${item.descricao}</div>` : ''}
            <div class="card-info">📊 Mínimo: ${item.estoque_minimo}</div>
            <div class="quantity-badge ${isLowStock ? 'quantity-low' : 'quantity-ok'}">
                ${item.quantidade} unidades
            </div>
            <button class="delete-btn" onclick="excluirItem(${item.id})" style="margin-top: 10px; width: 100%;">🗑️ Excluir</button>
        `;
        
        grid.appendChild(card);
    });
}

function atualizarSelectItens() {
    const select = document.getElementById('itemRetirada');
    select.innerHTML = '<option value="">Selecione o item...</option>';
    
    estoque.forEach(item => {
        const option = document.createElement('option');
        option.value = item.id;
        option.textContent = `${item.tipo} - ${item.marca} ${item.modelo} - ${item.codigo_barras} (${item.quantidade} disponíveis)`;
        select.appendChild(option);
    });
}

function atualizarSelectSetores() {
    const select = document.getElementById('setorRetirada');
    select.innerHTML = '<option value="">Selecione o setor...</option>';
    
    setores.forEach(setor => {
        const option = document.createElement('option');
        option.value = setor.id;
        option.textContent = setor.nome;
        select.appendChild(option);
    });
}

function atualizarSelectSetoresDefeito() {
    const select = document.getElementById('setorDefeito');
    select.innerHTML = '<option value="">Selecione o setor...</option>';
    
    setores.forEach(setor => {
        const option = document.createElement('option');
        option.value = setor.id;
        option.textContent = setor.nome;
        select.appendChild(option);
    });
}

function atualizarListaSetores() {
    const lista = document.getElementById('listaSetores');
    lista.innerHTML = '';
    
    setores.forEach(setor => {
        const div = document.createElement('div');
        div.className = 'sector-item';
        div.innerHTML = `
            <span><strong>🏢 ${setor.nome}</strong></span>
            <button class="delete-btn" onclick="excluirSetor(${setor.id})">🗑️ Excluir</button>
        `;
        lista.appendChild(div);
    });
}

function atualizarRelatorio() {
    const tbody = document.getElementById('corpoRelatorio');
    tbody.innerHTML = '';
    
    retiradas.slice().reverse().forEach(retirada => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${new Date(retirada.data_retirada).toLocaleDateString('pt-BR')}</td>
            <td>${retirada.tipo}</td>
            <td>${retirada.marca}</td>
            <td>${retirada.modelo}</td>
            <td>${retirada.codigo_barras}</td>
            <td>${retirada.quantidade}</td>
            <td>${retirada.responsavel}</td>
            <td>${retirada.setor_nome}</td>
        `;
        tbody.appendChild(tr);
    });
}

function atualizarListaDefeitos() {
    const lista = document.getElementById('listaDefeitos');
    
    if(defeitos.length === 0) {
        lista.innerHTML = `
            <div class="empty-state">
                <div class="empty-state-icon">✓</div>
                <p><strong>Nenhum item com defeito registrado</strong></p>
                <p>Quando houver toners ou tintas com defeito, eles aparecerão aqui.</p>
            </div>
        `;
        return;
    }
    
    lista.innerHTML = '';
    
    defeitos.slice().reverse().forEach(defeito => {
        const div = document.createElement('div');
        div.className = `defect-item status-${defeito.status}`;
        
        const dataFormatada = new Date(defeito.criado_em).toLocaleDateString('pt-BR', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });

        const statusTexto = {
            'aguardando': '⏳ Aguardando',
            'manutencao': '🔧 Em Manutenção',
            'concluido': '✅ Concluído'
        };

        const statusBadgeClass = `status-badge status-${defeito.status}`;
        
        div.innerHTML = `
            <div class="defect-header">
                <div>
                    <div class="defect-title">⚠️ ${defeito.tipo} - ${defeito.marca}</div>
                    <div class="defect-subtitle">Modelo: ${defeito.modelo}</div>
                </div>
                <button class="delete-btn" onclick="excluirDefeito(${defeito.id})">🗑️ Remover</button>
            </div>
            <div class="defect-info-row">
                <div class="defect-info-item">🏢 Setor: <strong>${defeito.setor_nome}</strong></div>
                <div>
                    <span class="${statusBadgeClass}">${statusTexto[defeito.status]}</span>
                </div>
            </div>
            <div style="margin-top: 15px;">
                <label style="font-size: 14px; color: #6c757d;">Alterar Status:</label>
                <select class="status-select" onchange="alterarStatus(${defeito.id}, this.value)" style="margin-left: 10px;">
                    <option value="aguardando" ${defeito.status === 'aguardando' ? 'selected' : ''}>⏳ Aguardando</option>
                    <option value="manutencao" ${defeito.status === 'manutencao' ? 'selected' : ''}>🔧 Em Manutenção</option>
                    <option value="concluido" ${defeito.status === 'concluido' ? 'selected' : ''}>✅ Concluído</option>
                </select>
            </div>
            <div class="defect-description">
                <strong>Defeito:</strong><br>
                ${defeito.descricao}
            </div>
            <div class="defect-date">📅 Registrado em: ${dataFormatada}</div>
        `;
        
        lista.appendChild(div);
    });
}

// ===== FUNÇÕES AUXILIARES =====
function definirDataAtual() {
    const hoje = new Date();
    const ano = hoje.getFullYear();
    const mes = String(hoje.getMonth() + 1).padStart(2, '0');
    const dia = String(hoje.getDate()).padStart(2, '0');
    const dataFormatada = `${ano}-${mes}-${dia}`;
    document.getElementById('dataRetirada').value = dataFormatada;
}

function openTab(tabName) {
    const contents = document.querySelectorAll('.tab-content');
    const tabs = document.querySelectorAll('.tab');
    
    contents.forEach(c => c.classList.remove('active'));
    tabs.forEach(t => t.classList.remove('active'));
    
    document.getElementById(tabName).classList.add('active');
    event.target.classList.add('active');
}

function aumentarQuantidade() {
    if(quantidadeRetiradaAtual < quantidadeMaximaDisponivel) {
        quantidadeRetiradaAtual++;
        document.getElementById('quantidadeRetirada').textContent = quantidadeRetiradaAtual;
    } else {
        alert('⚠️ Quantidade máxima disponível: ' + quantidadeMaximaDisponivel);
    }
}

function diminuirQuantidade() {
    if(quantidadeRetiradaAtual > 1) {
        quantidadeRetiradaAtual--;
        document.getElementById('quantidadeRetirada').textContent = quantidadeRetiradaAtual;
    }
}

function atualizarQuantidadeMaxima() {
    const itemId = parseInt(document.getElementById('itemRetirada').value);
    const item = estoque.find(i => i.id === itemId);
    
    if(item) {
        quantidadeMaximaDisponivel = item.quantidade;
        quantidadeRetiradaAtual = 1;
        document.getElementById('quantidadeRetirada').textContent = quantidadeRetiradaAtual;
    }
}

function exportarExcel() {
    if(retiradas.length === 0) {
        alert('⚠️ Não há retiradas para exportar!');
        return;
    }

    let csv = 'Data;Tipo;Marca;Modelo;Codigo de Barras;Quantidade;Responsavel;Setor\n';
    
    retiradas.forEach(r => {
        const dataFormatada = new Date(r.data_retirada).toLocaleDateString('pt-BR');
        csv += `${dataFormatada};${r.tipo};${r.marca};${r.modelo};${r.codigo_barras};${r.quantidade};${r.responsavel};${r.setor_nome}\n`;
    });
    
    const blob = new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    
    link.setAttribute('href', url);
    link.setAttribute('download', `relatorio_retiradas_${new Date().toISOString().split('T')[0]}.csv`);
    link.style.visibility = 'hidden';
    
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    
    alert('✅ Relatório exportado com sucesso!');
}

// Preview de imagem
document.getElementById('foto').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if(file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('previewCadastro');
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
});

// Scanner (manter funções existentes)
let bufferScanner = '';
let timeoutScanner = null;

document.addEventListener('keypress', function(e) {
    if(e.target.tagName === 'TEXTAREA' || 
       (e.target.tagName === 'INPUT' && 
        e.target.id !== 'codigoBarras' && 
        e.target.id !== 'codigoBarrasRetirada')) {
        return;
    }

    clearTimeout(timeoutScanner);
    
    if(e.key === 'Enter') {
        if(bufferScanner.length > 0) {
            processarCodigoBarras(bufferScanner);
            bufferScanner = '';
        }
    } else {
        bufferScanner += e.key;
        timeoutScanner = setTimeout(() => {
            bufferScanner = '';
        }, 100);
    }
});

function processarCodigoBarras(codigo) {
    const tabAtiva = document.querySelector('.tab-content.active');
    
    if(tabAtiva.id === 'cadastro' && scannerAtivoCadastro) {
        document.getElementById('codigoBarras').value = codigo;
        document.getElementById('codigoBarras').focus();
    } else if(tabAtiva.id === 'retirada' && scannerAtivoRetirada) {
        document.getElementById('codigoBarrasRetirada').value = codigo;
        buscarProdutoPorCodigo(codigo);
    }
}

function ativarScannerCadastro() {
    scannerAtivoCadastro = !scannerAtivoCadastro;
    const alert = document.getElementById('scannerAlertCadastro');
    const badge = document.getElementById('scannerBadgeCadastro');
    const input = document.getElementById('codigoBarras');
    
    if(scannerAtivoCadastro) {
        alert.style.display = 'flex';
        badge.style.display = 'block';
        input.classList.add('barcode-input');
        input.focus();
    } else {
        alert.style.display = 'none';
        badge.style.display = 'none';
        input.classList.remove('barcode-input');
    }
}

function ativarScannerRetirada() {
    scannerAtivoRetirada = !scannerAtivoRetirada;
    const alert = document.getElementById('scannerAlertRetirada');
    const badge = document.getElementById('scannerBadgeRetirada');
    const input = document.getElementById('codigoBarrasRetirada');
    
    if(scannerAtivoRetirada) {
        alert.style.display = 'flex';
        badge.style.display = 'block';
        input.classList.add('barcode-input');
        input.focus();
    } else {
        alert.style.display = 'none';
        badge.style.display = 'none';
        input.classList.remove('barcode-input');
    }
}

document.getElementById('codigoBarrasRetirada').addEventListener('input', function() {
    const codigo = this.value.trim();
    if(codigo.length > 0) {
        buscarProdutoPorCodigo(codigo);
    }
});

function buscarProdutoPorCodigo(codigo) {
    const produto = estoque.find(p => p.codigo_barras === codigo);
    
    if(produto) {
        document.getElementById('itemRetirada').value = produto.id;
        atualizarQuantidadeMaxima();
        
        const input = document.getElementById('codigoBarrasRetirada');
        input.style.background = '#d4edda';
        setTimeout(() => {
            input.style.background = '';
        }, 1000);
    }
}

// ===== INICIALIZAÇÃO =====
carregarDados();
definirDataAtual();














// Carregar pedidos do admin
async function carregarPedidosAdmin() {
    try {
        const response = await fetch('../api/pedidos.php?action=todos');
        const result = await response.json();
        
        if (result.success) {
            window.todosPedidos = result.data; // Guardar para filtragem
            renderizarPedidosAdmin(result.data);
        } else {
            alert('Erro ao carregar pedidos: ' + result.message);
        }
    } catch (error) {
        console.error('Erro:', error);
        alert('Erro ao carregar pedidos');
    }
}

// Renderizar pedidos do admin
function renderizarPedidosAdmin(pedidos) {
    const container = document.getElementById('pedidosAdminList');
    
    if (pedidos.length === 0) {
        container.innerHTML = '<p style="text-align: center; color: #999;">Nenhum pedido encontrado</p>';
        return;
    }
    
    container.innerHTML = '';
    
    const statusTexto = {
        'aguardando': '⏳ Aguardando',
        'em_andamento': '🔄 Em Andamento',
        'entregue': '✅ Entregue',
        'cancelado': '❌ Cancelado'
    };
    
    pedidos.forEach(pedido => {
        const div = document.createElement('div');
        div.className = `pedido-admin-card pedido-${pedido.status}`;
        
        const tipoIcon = pedido.tipo_item === 'toner' ? '🖨️' : '🎨';
        const dataFormatada = new Date(pedido.criado_em).toLocaleString('pt-BR');
        
        div.innerHTML = `
            <div class="pedido-admin-header">
                <span class="pedido-numero">#${pedido.id}</span>
                <span class="status-badge status-${pedido.status}">${statusTexto[pedido.status]}</span>
            </div>
            <div class="pedido-admin-content">
                <div class="pedido-detalhes">
                    <p><strong>👤 Solicitante:</strong> ${pedido.usuario_nome}</p>
                    <p><strong>📍 Local:</strong> ${pedido.local_solicitante}</p>
                    <p><strong>${tipoIcon} Item:</strong> ${pedido.tipo_item === 'toner' ? 'Toner' : 'Tinta'}</p>
                    <p><strong>🏷️ Marca:</strong> ${pedido.marca}</p>
                    <p><strong>📦 Modelo:</strong> ${pedido.modelo}</p>
                    <p><strong>🔢 Quantidade:</strong> ${pedido.quantidade}</p>
                    ${pedido.descricao ? `<p><strong>📝 Obs:</strong> ${pedido.descricao}</p>` : ''}
                    <p style="font-size: 12px; color: #999; margin-top: 10px;">📅 ${dataFormatada}</p>
                </div>
                <div class="pedido-controles">
                    <select class="select-status" id="status-${pedido.id}">
                        <option value="aguardando" ${pedido.status === 'aguardando' ? 'selected' : ''}>⏳ Aguardando</option>
                        <option value="em_andamento" ${pedido.status === 'em_andamento' ? 'selected' : ''}>🔄 Em Andamento</option>
                        <option value="entregue" ${pedido.status === 'entregue' ? 'selected' : ''}>✅ Entregue</option>
                        <option value="cancelado" ${pedido.status === 'cancelado' ? 'selected' : ''}>❌ Cancelado</option>
                    </select>
                    <button class="btn-atualizar-status" onclick="atualizarStatusPedido(${pedido.id})">
                        💾 Atualizar Status
                    </button>
                </div>
            </div>
        `;
        
        container.appendChild(div);
    });
}

// Atualizar status do pedido
async function atualizarStatusPedido(id) {
    const novoStatus = document.getElementById(`status-${id}`).value;
    
    try {
        const response = await fetch('../api/pedidos.php?action=status', {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id, status: novoStatus })
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert('✅ Status atualizado com sucesso!');
            carregarPedidosAdmin();
        } else {
            alert('❌ Erro: ' + result.message);
        }
    } catch (error) {
        console.error('Erro:', error);
        alert('❌ Erro ao atualizar status');
    }
}

// Filtrar pedidos
function filtrarPedidos() {
    const filtro = document.getElementById('filtroStatus').value;
    
    if (!window.todosPedidos) return;
    
    if (filtro === '') {
        renderizarPedidosAdmin(window.todosPedidos);
    } else {
        const pedidosFiltrados = window.todosPedidos.filter(p => p.status === filtro);
        renderizarPedidosAdmin(pedidosFiltrados);
    }
}

// Carregar ao abrir aba
document.addEventListener('DOMContentLoaded', function() {
    if (typeof carregarPedidosAdmin === 'function') {
        carregarPedidosAdmin();
    }
});