<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'>";
echo "<style>
    body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #1a1a2e; color: #eee; padding: 20px; }
    .container { max-width: 1200px; margin: 0 auto; }
    h1 { color: #0f3460; background: #16213e; padding: 20px; border-radius: 10px; text-align: center; }
    .test-box { background: #16213e; margin: 20px 0; padding: 20px; border-radius: 10px; border-left: 5px solid #4CAF50; }
    .test-box.error { border-left-color: #f44336; }
    .test-box.warning { border-left-color: #ff9800; }
    .success { color: #4CAF50; font-weight: bold; }
    .error { color: #f44336; font-weight: bold; }
    .warning { color: #ff9800; font-weight: bold; }
    .info { color: #2196F3; }
    pre { background: #0f0f0f; padding: 15px; border-radius: 5px; overflow-x: auto; color: #0f3460; }
    table { width: 100%; border-collapse: collapse; margin: 10px 0; }
    th { background: #0f3460; color: white; padding: 12px; text-align: left; }
    td { background: #16213e; padding: 10px; border-bottom: 1px solid #0f3460; }
    .btn { background: #0f3460; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; margin: 5px; }
    .btn:hover { background: #1a5490; }
    .step { background: #0f3460; color: white; padding: 5px 10px; border-radius: 50%; margin-right: 10px; }
</style></head><body><div class='container'>";

echo "<h1>🔍 VERIFICAÇÃO COMPLETA DO SISTEMA</h1>";

$erros = [];
$avisos = [];
$sucessos = [];

// ========================================
// TESTE 1: Arquivos necessários
// ========================================
echo "<div class='test-box'>";
echo "<h2><span class='step'>1</span>Arquivos do Sistema</h2>";

$arquivos = [
    'config/Database.php' => 'Conexão com banco de dados',
    'controllers/AuthController.php' => 'Autenticação',
    'controllers/UsuarioController.php' => 'Gerenciamento de usuários',
    'models/Usuario.php' => 'Model de usuário',
    'api/usuarios.php' => 'API REST'
];

foreach ($arquivos as $arquivo => $desc) {
    if (file_exists($arquivo)) {
        echo "<p class='success'>✅ $arquivo - $desc</p>";
        $sucessos[] = "Arquivo $arquivo existe";
    } else {
        echo "<p class='error'>❌ $arquivo - NÃO ENCONTRADO</p>";
        $erros[] = "Arquivo $arquivo não encontrado";
    }
}
echo "</div>";

// ========================================
// TESTE 2: Database.php
// ========================================
echo "<div class='test-box'>";
echo "<h2><span class='step'>2</span>Classe Database</h2>";

try {
    require_once 'config/Database.php';
    echo "<p class='success'>✅ Database.php carregado</p>";
    
    // Testar getInstance()
    $db = Database::getInstance();
    if ($db instanceof PDO) {
        echo "<p class='success'>✅ Database::getInstance() retorna PDO</p>";
        $sucessos[] = "getInstance() funciona";
        
        // Testar query
        $stmt = $db->query("SELECT 1");
        echo "<p class='success'>✅ Conexão com MySQL OK</p>";
        $sucessos[] = "Conexão MySQL funcionando";
        
    } else {
        echo "<p class='error'>❌ getInstance() não retorna PDO</p>";
        $erros[] = "getInstance() não retorna PDO";
    }
    
} catch (Exception $e) {
    echo "<p class='error'>❌ ERRO: " . $e->getMessage() . "</p>";
    $erros[] = "Database: " . $e->getMessage();
}
echo "</div>";

// ========================================
// TESTE 3: Tabela usuarios
// ========================================
echo "<div class='test-box'>";
echo "<h2><span class='step'>3</span>Tabela 'usuarios'</h2>";

try {
    $stmt = $db->query("SHOW TABLES LIKE 'usuarios'");
    if ($stmt->rowCount() > 0) {
        echo "<p class='success'>✅ Tabela 'usuarios' existe</p>";
        
        // Estrutura
        $stmt = $db->query("DESCRIBE usuarios");
        $campos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table>";
        echo "<tr><th>Campo</th><th>Tipo</th><th>Chave</th></tr>";
        foreach ($campos as $campo) {
            echo "<tr><td>{$campo['Field']}</td><td>{$campo['Type']}</td><td>{$campo['Key']}</td></tr>";
        }
        echo "</table>";
        
        // Contar usuários
        $stmt = $db->query("SELECT COUNT(*) as total FROM usuarios");
        $total = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "<p>Total de usuários: <strong>{$total['total']}</strong></p>";
        
        if ($total['total'] > 0) {
            $sucessos[] = "Tabela usuarios OK com {$total['total']} usuários";
        } else {
            $avisos[] = "Tabela usuarios vazia - crie um usuário admin";
        }
        
    } else {
        echo "<p class='error'>❌ Tabela 'usuarios' não existe!</p>";
        $erros[] = "Tabela usuarios não existe";
        
        echo "<h3>Execute este SQL:</h3>";
        echo "<pre>CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    tipo ENUM('admin', 'usuario') DEFAULT 'usuario',
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO usuarios (nome, usuario, senha, tipo) VALUES 
('Admin', 'admin', '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');</pre>";
    }
} catch (Exception $e) {
    echo "<p class='error'>❌ ERRO: " . $e->getMessage() . "</p>";
    $erros[] = "Tabela usuarios: " . $e->getMessage();
}
echo "</div>";

// ========================================
// TESTE 4: AuthController
// ========================================
echo "<div class='test-box'>";
echo "<h2><span class='step'>4</span>AuthController</h2>";

try {
    require_once 'controllers/AuthController.php';
    echo "<p class='success'>✅ AuthController carregado</p>";
    
    if (class_exists('AuthController')) {
        echo "<p class='success'>✅ Classe AuthController existe</p>";
        
        $metodos = ['verificarAutenticacao', 'verificarAdmin', 'login', 'logout'];
        foreach ($metodos as $metodo) {
            if (method_exists('AuthController', $metodo)) {
                echo "<p class='success'>✅ Método $metodo() existe</p>";
            } else {
                echo "<p class='error'>❌ Método $metodo() NÃO existe</p>";
                $erros[] = "AuthController::$metodo() não existe";
            }
        }
        
        $sucessos[] = "AuthController OK";
    }
} catch (Exception $e) {
    echo "<p class='error'>❌ ERRO: " . $e->getMessage() . "</p>";
    $erros[] = "AuthController: " . $e->getMessage();
}
echo "</div>";

// ========================================
// TESTE 5: UsuarioController
// ========================================
echo "<div class='test-box'>";
echo "<h2><span class='step'>5</span>UsuarioController</h2>";

try {
    require_once 'controllers/UsuarioController.php';
    echo "<p class='success'>✅ UsuarioController carregado</p>";
    
    if (class_exists('UsuarioController')) {
        echo "<p class='success'>✅ Classe UsuarioController existe</p>";
        
        $metodos = ['listar', 'criar', 'atualizar', 'excluir'];
        foreach ($metodos as $metodo) {
            if (method_exists('UsuarioController', $metodo)) {
                echo "<p class='success'>✅ Método $metodo() existe</p>";
            } else {
                echo "<p class='error'>❌ Método $metodo() NÃO existe</p>";
                $erros[] = "UsuarioController::$metodo() não existe";
            }
        }
        
        $sucessos[] = "UsuarioController OK";
    }
} catch (Exception $e) {
    echo "<p class='error'>❌ ERRO: " . $e->getMessage() . "</p>";
    $erros[] = "UsuarioController: " . $e->getMessage();
}
echo "</div>";

// ========================================
// TESTE 6: Simular Listagem
// ========================================
echo "<div class='test-box'>";
echo "<h2><span class='step'>6</span>Teste de Listagem (sem autenticação)</h2>";

try {
    ob_start();
    UsuarioController::listar();
    $output = ob_get_clean();
    
    $json = json_decode($output, true);
    
    if ($json && isset($json['success'])) {
        if ($json['success']) {
            echo "<p class='success'>✅ UsuarioController::listar() funciona!</p>";
            echo "<p>Usuários retornados: <strong>" . count($json['data']) . "</strong></p>";
            $sucessos[] = "Listagem funciona";
            
            if (count($json['data']) > 0) {
                echo "<table>";
                echo "<tr><th>ID</th><th>Nome</th><th>Usuário</th><th>Tipo</th></tr>";
                foreach (array_slice($json['data'], 0, 5) as $user) {
                    echo "<tr>";
                    echo "<td>{$user['id']}</td>";
                    echo "<td>{$user['nome']}</td>";
                    echo "<td>{$user['usuario']}</td>";
                    echo "<td>{$user['tipo']}</td>";
                    echo "</tr>";
                }
                echo "</table>";
            }
        } else {
            echo "<p class='warning'>⚠️ Listagem retornou erro: " . $json['message'] . "</p>";
            $avisos[] = "Listagem: " . $json['message'];
        }
    } else {
        echo "<p class='error'>❌ Resposta não é JSON válido</p>";
        echo "<pre>" . htmlspecialchars(substr($output, 0, 500)) . "</pre>";
        $erros[] = "Resposta de listagem não é JSON";
    }
    
} catch (Exception $e) {
    echo "<p class='error'>❌ ERRO: " . $e->getMessage() . "</p>";
    $erros[] = "Listagem: " . $e->getMessage();
}
echo "</div>";

// ========================================
// TESTE 7: API usuarios.php
// ========================================
echo "<div class='test-box'>";
echo "<h2><span class='step'>7</span>Endpoint da API</h2>";

if (file_exists('api/usuarios.php')) {
    echo "<p class='success'>✅ api/usuarios.php existe</p>";
    echo "<p class='info'>Endpoint: <strong>http://localhost:8000/api/usuarios.php</strong></p>";
    echo "<p class='warning'>⚠️ Esta API requer autenticação como admin para funcionar</p>";
    $sucessos[] = "API endpoint existe";
} else {
    echo "<p class='error'>❌ api/usuarios.php NÃO EXISTE</p>";
    $erros[] = "API endpoint não encontrado";
}
echo "</div>";

// ========================================
// RESUMO FINAL
// ========================================
echo "<div class='test-box' style='border-left-color: " . (count($erros) > 0 ? '#f44336' : '#4CAF50') . "'>";
echo "<h2>📊 RESUMO FINAL</h2>";

echo "<h3 class='success'>✅ Sucessos (" . count($sucessos) . "):</h3>";
foreach ($sucessos as $s) {
    echo "<p>• $s</p>";
}

if (count($avisos) > 0) {
    echo "<h3 class='warning'>⚠️ Avisos (" . count($avisos) . "):</h3>";
    foreach ($avisos as $a) {
        echo "<p>• $a</p>";
    }
}

if (count($erros) > 0) {
    echo "<h3 class='error'>❌ Erros (" . count($erros) . "):</h3>";
    foreach ($erros as $e) {
        echo "<p>• $e</p>";
    }
}

if (count($erros) === 0) {
    echo "<div style='background: #4CAF50; color: white; padding: 20px; border-radius: 10px; margin-top: 20px; text-align: center;'>";
    echo "<h2>🎉 SISTEMA 100% FUNCIONAL!</h2>";
    echo "<p>Todos os testes passaram com sucesso!</p>";
    echo "<a href='index.php' class='btn'>Ir para o Login</a>";
    echo "</div>";
} else {
    echo "<div style='background: #f44336; color: white; padding: 20px; border-radius: 10px; margin-top: 20px;'>";
    echo "<h2>⚠️ Sistema com Problemas</h2>";
    echo "<p>Corrija os erros acima antes de usar o sistema.</p>";
    echo "</div>";
}

echo "</div>";
echo "</div></body></html>";
?>