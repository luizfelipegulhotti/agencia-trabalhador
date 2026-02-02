<?php
session_start();
require_once __DIR__ . '/../controllers/AuthController.php';
AuthController::verificarAutenticacao();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel do Usuário</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .dashboard-header {
            background: white;
            padding: 20px 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .dashboard-header h1 {
            color: #667eea;
            font-size: 28px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .user-info span {
            color: #666;
            font-weight: 500;
        }
        
        .btn-logout {
            background: #f44336;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .btn-logout:hover {
            background: #d32f2f;
            transform: translateY(-2px);
        }
        
        .dashboard-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }
        
        .section-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .section-title {
            color: #667eea;
            font-size: 24px;
            margin-bottom: 20px;
            border-bottom: 3px solid #667eea;
            padding-bottom: 10px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: border 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            width: 100%;
        }
        
        .btn-primary:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .pedidos-list {
            max-height: 600px;
            overflow-y: auto;
        }
        
        .pedido-item {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 15px;
            border-left: 5px solid #667eea;
            transition: all 0.3s;
        }
        
        .pedido-item:hover {
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            transform: translateX(5px);
        }
        
        .pedido-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .pedido-id {
            font-weight: bold;
            color: #667eea;
        }
        
        .status-badge {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-aguardando {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-em_andamento {
            background: #cfe2ff;
            color: #084298;
        }
        
        .status-entregue {
            background: #d1e7dd;
            color: #0f5132;
        }
        
        .status-cancelado {
            background: #f8d7da;
            color: #842029;
        }
        
        .pedido-info {
            margin: 10px 0;
        }
        
        .pedido-info p {
            margin: 5px 0;
            color: #666;
        }
        
        .pedido-info strong {
            color: #333;
        }
        
        .pedido-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .btn-edit,
        .btn-cancel {
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .btn-edit {
            background: #2196F3;
            color: white;
        }
        
        .btn-edit:hover {
            background: #1976D2;
        }
        
        .btn-cancel {
            background: #f44336;
            color: white;
        }
        
        .btn-cancel:hover {
            background: #d32f2f;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #999;
        }
        
        .empty-state-icon {
            font-size: 60px;
            margin-bottom: 20px;
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            animation: fadeIn 0.3s;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .modal-content {
            background: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 15px;
            width: 90%;
            max-width: 600px;
            animation: slideDown 0.3s;
        }
        
        @keyframes slideDown {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        .close-modal {
            float: right;
            font-size: 28px;
            font-weight: bold;
            color: #aaa;
            cursor: pointer;
        }
        
        .close-modal:hover {
            color: #000;
        }
        
        @media (max-width: 968px) {
            .dashboard-content {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <header class="dashboard-header">
            <h1>🖨️ Painel de Pedidos</h1>
            <div class="user-info">
                <span>👤 <?php echo htmlspecialchars($_SESSION['user_nome']); ?></span>
                <a href="../logout.php" class="btn-logout">🚪 Sair</a>
            </div>
        </header>
        
        <main class="dashboard-content">
            <!-- Seção: Novo Pedido -->
            <div class="section-card">
                <h2 class="section-title">📝 Novo Pedido</h2>
                <form id="formNovoPedido">
                    <div class="form-group">
                        <label for="tipoItem">Tipo de Item *</label>
                        <select id="tipoItem" name="tipo_item" required>
                            <option value="">Selecione...</option>
                            <option value="toner">🖨️ Toner</option>
                            <option value="tinta">🎨 Tinta</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="marca">Marca *</label>
                        <input type="text" id="marca" name="marca" placeholder="Ex: HP, Canon, Epson..." required>
                    </div>
                    
                    <div class="form-group">
                        <label for="modelo">Modelo *</label>
                        <input type="text" id="modelo" name="modelo" placeholder="Ex: CF283A, 664..." required>
                    </div>
                    
                    <div class="form-group">
                        <label for="quantidade">Quantidade *</label>
                        <input type="number" id="quantidade" name="quantidade" min="1" value="1" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="localSolicitante">Local *</label>
                        <input type="text" id="localSolicitante" name="local_solicitante" placeholder="Ex: Setor Administrativo, Sala 101..." required>
                    </div>
                    
                    <div class="form-group">
                        <label for="descricao">Observações</label>
                        <textarea id="descricao" name="descricao" placeholder="Informações adicionais (opcional)..."></textarea>
                    </div>
                    
                    <button type="submit" class="btn-primary">✅ Enviar Pedido</button>
                </form>
            </div>
            
            <!-- Seção: Meus Pedidos -->
            <div class="section-card">
                <h2 class="section-title">📋 Meus Pedidos</h2>
                <div id="pedidosList" class="pedidos-list">
                    <div class="empty-state">
                        <div class="empty-state-icon">📦</div>
                        <p>Carregando pedidos...</p>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Modal de Edição -->
    <div id="modalEditarPedido" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="fecharModalEditar()">&times;</span>
            <h2 class="section-title">✏️ Editar Pedido</h2>
            <form id="formEditarPedido">
                <input type="hidden" id="editPedidoId">
                
                <div class="form-group">
                    <label for="editTipoItem">Tipo de Item *</label>
                    <select id="editTipoItem" required>
                        <option value="toner">🖨️ Toner</option>
                        <option value="tinta">🎨 Tinta</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="editMarca">Marca *</label>
                    <input type="text" id="editMarca" required>
                </div>
                
                <div class="form-group">
                    <label for="editModelo">Modelo *</label>
                    <input type="text" id="editModelo" required>
                </div>
                
                <div class="form-group">
                    <label for="editQuantidade">Quantidade *</label>
                    <input type="number" id="editQuantidade" min="1" required>
                </div>
                
                <div class="form-group">
                    <label for="editLocal">Local *</label>
                    <input type="text" id="editLocal" required>
                </div>
                
                <div class="form-group">
                    <label for="editDescricao">Observações</label>
                    <textarea id="editDescricao"></textarea>
                </div>
                
                <button type="submit" class="btn-primary">💾 Salvar Alterações</button>
            </form>
        </div>
    </div>
    
    <script src="../assets/js/pedidos.js"></script>
</body>
</html>