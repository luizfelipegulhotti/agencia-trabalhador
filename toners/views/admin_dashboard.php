<?php
session_start();
require_once __DIR__ . '/../controllers/AuthController.php';
AuthController::verificarAdmin();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/css/adm.css">
    <link rel="stylesheet" href="../assets/css/curriculos_admin.css">
    <title>Painel de Currículos - Agência do Trabalhador</title>
</head>
<body>
    <header>
        <div class="header-content">
            <h1>📋 Gerenciamento de Currículos</h1>
            <div class="user-info">
                <span>Bem-vindo, Administrador</span>
                <a href="../logout.php" class="btn-logout">Sair</a>
            </div>
        </div>
    </header>
    
    <main class="container">
        <!-- Barra de Ferramentas -->
        <div class="toolbar">
            <div class="search-section">
                <div class="search-box">
                    <input type="text" id="searchInput" placeholder="🔍 Pesquisar por nome...">
                </div>
                
                <select id="filtroSituacao" class="filter-select">
                    <option value="">Todas as Situações</option>
                    <option value="aguardando">⏳ Aguardando</option>
                    <option value="encaminhado">✅ Encaminhado</option>
                </select>
                
                <select id="filtroAtivo" class="filter-select">
                    <option value="">Todos os Status</option>
                    <option value="1">🟢 Ativos</option>
                    <option value="0">🔴 Inativos</option>
                </select>
                
                <select id="ordenacao" class="filter-select">
                    <option value="recentes">🕒 Mais Recentes</option>
                    <option value="alfabetica">🔤 Ordem Alfabética</option>
                </select>
            </div>
            
            <div class="stats-section">
                <div class="stat-card">
                    <span class="stat-label">Total</span>
                    <span class="stat-value" id="totalCurriculos">0</span>
                </div>
                <div class="stat-card aguardando">
                    <span class="stat-label">Aguardando</span>
                    <span class="stat-value" id="totalAguardando">0</span>
                </div>
                <div class="stat-card encaminhado">
                    <span class="stat-label">Encaminhados</span>
                    <span class="stat-value" id="totalEncaminhados">0</span>
                </div>
            </div>
        </div>
        
        <!-- Grid de Currículos -->
        <div id="curriculosGrid" class="curriculos-grid">
            <!-- Cards serão inseridos aqui via JavaScript -->
        </div>
        
        <!-- Loading -->
        <div id="loading" class="loading" style="display: none;">
            <div class="spinner"></div>
            <p>Carregando currículos...</p>
        </div>
        
        <!-- Mensagem de Vazio -->
        <div id="emptyState" class="empty-state" style="display: none;">
            <div class="empty-icon">📄</div>
            <h3>Nenhum currículo encontrado</h3>
            <p>Não há currículos cadastrados com os filtros selecionados.</p>
        </div>
    </main>
    
    <!-- Modal de Visualização -->
    <div id="modalVisualizacao" class="modal-overlay" style="display: none;">
        <div class="modal-content modal-large">
            <div class="modal-header">
                <h2>📄 Detalhes do Currículo</h2>
                <button class="btn-close-modal" onclick="fecharModal()">&times;</button>
            </div>
            <div class="modal-body" id="modalBody">
                <!-- Conteúdo do currículo será inserido aqui -->
            </div>
        </div>
    </div>
    
    <script src="../assets/js/curriculos_admin.js"></script>
</body>
</html>