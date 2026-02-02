
<?php

session_start();

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>


<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro de Currículo - Agência do Trabalhador</title>
      <link rel="stylesheet" href="../assets/css/curriculo.css">
</head>
<body>
    <div class="curriculo-container">
        <div class="curriculo-box">
            <h1>Agência do Trabalhador</h1>
            <h2>Cadastro de Currículo</h2>
            
            <div id="alert-container"></div>
<form id="formCurriculo"
      action="api/curriculo.php"
      method="POST"
      enctype="multipart/form-data">
  
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

               
                
                <!-- Seção 1: Dados de Login -->
                <div class="secao">
                    <h3>Dados de Acesso</h3>
                    
                    <div class="form-group">
                        <label for="email">E-mail *</label>
                        <input type="email" id="email" name="email" required>
                    </div>

                    <div class="form-group">
                        <label for="senha">Senha *</label>
                        <input type="password" id="senha" name="senha" required minlength="6">
                        <small>Mínimo 6 caracteres</small>
                    </div>

                    <div class="form-group">
                        <label for="confirma_senha">Confirmar Senha *</label>
                        <input type="password" id="confirma_senha" name="confirma_senha" required minlength="6">
                    </div>
                </div>

                <!-- Seção 2: Foto -->
                <div class="secao">
                    <h3>Foto do Candidato</h3>
                    
                    <div class="form-group">
                        <label for="foto">Foto (JPG, PNG - máx 2MB)</label>
                        <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/jpg">
                        <div id="preview-foto"></div>
                    </div>
                </div>

                <!-- Seção 3: Dados Pessoais -->
                <div class="secao">
                    <h3>Dados Pessoais</h3>
                    
                    <div class="form-group">
                        <label for="nome_completo">Nome Completo *</label>
                        <input type="text" id="nome_completo" name="nome_completo" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="text">CPF *</label>
                            <input type="text" id="cpf" name="cpf" required maxlength="14" placeholder="000.000.000-00">
                        </div>

                        <div class="form-group">
                            <label for="rg">RG *</label>
                            <input type="text" id="rg" name="rg" required maxlength="20">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="data_nascimento">Data de Nascimento *</label>
                            <input type="date" id="data_nascimento" name="data_nascimento" required>
                        </div>

                        <div class="form-group">
                            <label for="estado_civil">Estado Civil *</label>
                            <select id="estado_civil" name="estado_civil" required>
                                <option value="">Selecione...</option>
                                <option value="Solteiro(a)">Solteiro(a)</option>
                                <option value="Casado(a)">Casado(a)</option>
                                <option value="Divorciado(a)">Divorciado(a)</option>
                                <option value="Viúvo(a)">Viúvo(a)</option>
                                <option value="União Estável">União Estável</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="endereco">Endereço Completo *</label>
                        <input type="text" id="endereco" name="endereco" required>
                    </div>
                </div>

                <!-- Seção 4: Formação -->
                <div class="secao">
                    <h3>Formação Acadêmica</h3>
                    
                    <div class="form-group">
                        <label for="escolaridade">Escolaridade *</label>
                        <select id="escolaridade" name="escolaridade" required>
                            <option value="">Selecione...</option>
                            <option value="Ensino Fundamental Incompleto">Ensino Fundamental Incompleto</option>
                            <option value="Ensino Fundamental Completo">Ensino Fundamental Completo</option>
                            <option value="Ensino Médio Incompleto">Ensino Médio Incompleto</option>
                            <option value="Ensino Médio Completo">Ensino Médio Completo</option>
                            <option value="Ensino Superior Incompleto">Ensino Superior Incompleto</option>
                            <option value="Ensino Superior Completo">Ensino Superior Completo</option>
                            <option value="Pós-Graduação">Pós-Graduação</option>
                            <option value="Mestrado">Mestrado</option>
                            <option value="Doutorado">Doutorado</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="formacao">Qual Formação/Curso?</label>
                        <input type="text" id="formacao" name="formacao" placeholder="Ex: Técnico em Informática, Bacharel em Administração, etc.">
                    </div>
                </div>

                <!-- Seção 5: Experiência Profissional -->
                <div class="secao">
                    <h3>Experiência Profissional</h3>
                    
                    <div class="form-group">
                        <label for="experiencia_profissional">Possui Experiência? *</label>
                        <select id="experiencia_profissional" name="experiencia_profissional" required>
                            <option value="">Selecione...</option>
                            <option value="Sim">Sim</option>
                            <option value="Não">Não</option>
                        </select>
                    </div>

                    <div id="campos-experiencia" style="display: none;">
                        <div class="form-group">
                            <label>Empresas Onde Trabalhou *</label>
                            <small style="display: block; margin-bottom: 10px;">Você pode adicionar até 10 empresas</small>
                            
                            <button type="button" id="btn-adicionar-empresa" class="btn-adicionar-empresa">
                                + Adicionar Empresa
                            </button>

                            <div id="empresas-selecionadas" class="empresas-selecionadas">
                                <!-- Empresas selecionadas aparecerão aqui -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal de Seleção de Empresas -->
                <div id="modal-empresas" class="modal-empresas" style="display: none;">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h3>Selecione a Empresa</h3>
                            <button type="button" class="btn-fechar-modal" id="btn-fechar-modal">&times;</button>
                        </div>
                        <div class="modal-body">
                            <div class="search-box">
                                <input type="text" id="pesquisa-empresa" placeholder="Pesquisar empresa..." autocomplete="off">
                            </div>
                            
                            <div class="empresas-lista" id="empresas-lista">
                                <div class="empresa-item" data-empresa="AVENORTE" data-cnpj="01.682.147/0001-71">
                                    <span class="empresa-nome">AVENORTE</span>
                                    <span class="empresa-cnpj">01.682.147/0001-71</span>
                                </div>
                                <div class="empresa-item" data-empresa="COPACOL - UNITÀ" data-cnpj="76.093.731/0001-90">
                                    <span class="empresa-nome">COPACOL - UNITÀ</span>
                                    <span class="empresa-cnpj">76.093.731/0001-90</span>
                                </div>
                                <div class="empresa-item" data-empresa="A. J. RORATO" data-cnpj="76.295.344/0001-37">
                                    <span class="empresa-nome">A. J. RORATO</span>
                                    <span class="empresa-cnpj">76.295.344/0001-37</span>
                                </div>
                                <div class="empresa-item" data-empresa="VIVEIRO KURMAN" data-cnpj="22.081.405/0001-34">
                                    <span class="empresa-nome">VIVEIRO KURMAN</span>
                                    <span class="empresa-cnpj">22.081.405/0001-34</span>
                                </div>
                                <div class="empresa-item" data-empresa="GTF" data-cnpj="85.070.068/0001-09">
                                    <span class="empresa-nome">GTF</span>
                                    <span class="empresa-cnpj">85.070.068/0001-09</span>
                                </div>
                                <div class="empresa-item" data-empresa="MANDIONORTE" data-cnpj="73.344.731/0001-28">
                                    <span class="empresa-nome">MANDIONORTE</span>
                                    <span class="empresa-cnpj">73.344.731/0001-28</span>
                                </div>
                                <div class="empresa-item" data-empresa="AMAFIL" data-cnpj="75.784.140/0001-05">
                                    <span class="empresa-nome">AMAFIL</span>
                                    <span class="empresa-cnpj">75.784.140/0001-05</span>
                                </div>
                                <div class="empresa-item" data-empresa="MOSOLI" data-cnpj="75.880.328/0001-49">
                                    <span class="empresa-nome">MOSOLI</span>
                                    <span class="empresa-cnpj">75.880.328/0001-49</span>
                                </div>
                                <div class="empresa-item" data-empresa="BOM DIA" data-cnpj="78.455.607/0010-44">
                                    <span class="empresa-nome">BOM DIA</span>
                                    <span class="empresa-cnpj">78.455.607/0010-44</span>
                                </div>
                                <div class="empresa-item" data-empresa="TRADIÇÃO" data-cnpj="03.383.709/0008-88">
                                    <span class="empresa-nome">TRADIÇÃO</span>
                                    <span class="empresa-cnpj">03.383.709/0008-88</span>
                                </div>
                                <div class="empresa-item" data-empresa="AUTELMEC" data-cnpj="07.375.954/0001-28">
                                    <span class="empresa-nome">AUTELMEC</span>
                                    <span class="empresa-cnpj">07.375.954/0001-28</span>
                                </div>
                                <div class="empresa-item" data-empresa="MKS" data-cnpj="44.420.608/0001-40">
                                    <span class="empresa-nome">MKS</span>
                                    <span class="empresa-cnpj">44.420.608/0001-40</span>
                                </div>
                                <div class="empresa-item" data-empresa="FAN MAQ" data-cnpj="12.570.061/0001-73">
                                    <span class="empresa-nome">FAN MAQ</span>
                                    <span class="empresa-cnpj">12.570.061/0001-73</span>
                                </div>
                                <div class="empresa-item" data-empresa="VOLTZ PAINEIS" data-cnpj="55.675.419/0001-35">
                                    <span class="empresa-nome">VOLTZ PAINEIS</span>
                                    <span class="empresa-cnpj">55.675.419/0001-35</span>
                                </div>
                                <div class="empresa-item" data-empresa="GRUPO MADERO" data-cnpj="13.783.221/0001-25">
                                    <span class="empresa-nome">GRUPO MADERO</span>
                                    <span class="empresa-cnpj">13.783.221/0001-25</span>
                                </div>
                                <div class="empresa-item" data-empresa="CAIÇARA" data-cnpj="03.432.910/0001-31">
                                    <span class="empresa-nome">CAIÇARA</span>
                                    <span class="empresa-cnpj">03.432.910/0001-31</span>
                                </div>
                                <div class="empresa-item" data-empresa="DR. CAIO FERNANDES" data-cnpj="36.680.812/0001-72">
                                    <span class="empresa-nome">DR. CAIO FERNANDES</span>
                                    <span class="empresa-cnpj">36.680.812/0001-72</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Botões -->
                <div class="form-actions">
                    <a href="index.php" class="btn-voltar">Voltar</a>
                    <button type="submit" class="btn-enviar" id="btnEnviar">Salvar e Enviar</button>
                </div>
            </form>
        </div>
    </div>
</form>

     <script src="../assets/js/curriculo.js"></script>
    

</body>
</html>