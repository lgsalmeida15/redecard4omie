<?php
ob_start(); // Inicia o buffer de saída antes de qualquer saída
session_start();

if (empty($_SESSION['usuario']) || !isset($_SESSION['banco_selecionado'])) {
    // Destrói a sessão se existir algum dado inconsistente
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit;
}

require 'db.php';

// Processamento de busca via AJAX (Novo)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'get_dados') {
    $filtros = [];
    $params = [];

    if (!empty($_GET['data_rede'])) {
        $filtros[] = "data_rede = :data_rede";
        $params[':data_rede'] = $_GET['data_rede'];
    }

    if (!empty($_GET['status'])) {
        $status = $_GET['status'];
        if (!is_array($status)) $status = explode(',', $status);
        $placeholders = [];
        foreach ($status as $i => $val) {
            $ph = ":status_$i";
            $placeholders[] = $ph;
            $params[$ph] = $val;
        }
        $filtros[] = "status IN (" . implode(',', $placeholders) . ")";
    }

    if (!empty($_GET['ponto_venda'])) {
        $pvs = $_GET['ponto_venda'];
        if (!is_array($pvs)) $pvs = explode(',', $pvs);
        $placeholders = [];
        foreach ($pvs as $i => $val) {
            $ph = ":pv_$i";
            $placeholders[] = $ph;
            $params[$ph] = $val;
        }
        $filtros[] = "ponto_venda IN (" . implode(',', $placeholders) . ")";
    }

    if (!empty($_GET['nsu'])) {
        $filtros[] = "(nsu ILIKE :nsu OR nsu_parcela ILIKE :nsu)";
        $params[':nsu'] = '%' . $_GET['nsu'] . '%';
    }

    $where = !empty($filtros) ? " WHERE " . implode(" AND ", $filtros) : "";
    
    // Contagem total para paginação
    $sqlCount = "SELECT COUNT(*) FROM redecard" . $where;
    $stmtCount = $pdo->prepare($sqlCount);
    $stmtCount->execute($params);
    $totalRegistros = $stmtCount->fetchColumn();

    // Paginação
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $offset = ($page - 1) * $limit;

    $sql = "SELECT * FROM redecard" . $where . " ORDER BY data_rede DESC LIMIT :limit OFFSET :offset";
    $stmt = $pdo->prepare($sql);
    
    // Bind manual para LIMIT e OFFSET (PostgreSQL/PDO)
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $dados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: application/json');
    echo json_encode([
        'dados' => $dados,
        'total' => $totalRegistros,
        'page' => $page,
        'limit' => $limit,
        'pages' => ceil($totalRegistros / $limit)
    ]);
    exit;
}

// Processamento de atualização via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'salvar_selecionados') {
    $response = ['status' => 'error', 'message' => 'Nenhum item selecionado'];
    
    if (!empty($_POST['itens'])) {
        try {
            $pdo->beginTransaction();
            $total = 0;
            
            $updateSql = "UPDATE redecard SET status = :status, observacao = :observacao WHERE id = :id";
            $stmt = $pdo->prepare($updateSql);

            foreach ($_POST['itens'] as $item) {
                $id = $item['id'] ?? 0;
                $status = $item['status'] ?? '';
                $observacao = $item['obs'] ?? '';
                
                if ($id > 0) {
                    $stmt->execute([
                        ':status' => $status,
                        ':observacao' => $observacao,
                        ':id' => $id
                    ]);
                    $total++;
                }
            }
            
            $pdo->commit();
            $response = ['status' => 'success', 'message' => "Foram atualizados $total registro(s) com sucesso."];
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log("Erro ao salvar itens: " . $e->getMessage());
            $response = ['status' => 'error', 'message' => 'Ocorreu um erro ao salvar os itens: ' . $e->getMessage()];
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Consulta normal para exibição
$filtros = [];
$params = [];

// Obter opções de status e ponto de venda
$statusQuery = $pdo->query("SELECT DISTINCT status FROM redecard WHERE status IS NOT NULL AND status != '' ORDER BY status");
$statusOptions = $statusQuery->fetchAll(PDO::FETCH_ASSOC);

$pontoVendaQuery = $pdo->query("SELECT DISTINCT ponto_venda FROM redecard WHERE ponto_venda IS NOT NULL AND ponto_venda != '' ORDER BY ponto_venda");
$pontoVendaOptions = $pontoVendaQuery->fetchAll(PDO::FETCH_ASSOC);

if (!empty($_GET['data_rede'])) {
    $filtros[] = "data_rede = :data_rede";
    $params[':data_rede'] = $_GET['data_rede'];
}

if (!empty($_GET['status'])) {
    $status = $_GET['status'];
    if (!is_array($status)) {
        $status = [$status];
    }

    $placeholders = [];
    foreach ($status as $i => $val) {
        $ph = ":status_$i";
        $placeholders[] = $ph;
        $params[$ph] = $val;
    }
    $filtros[] = "status IN (" . implode(',', $placeholders) . ")";
}

if (!empty($_GET['ponto_venda'])) {
    $pvs = $_GET['ponto_venda'];
    if (!is_array($pvs)) {
        $pvs = [$pvs];
    }

    $placeholders = [];
    foreach ($pvs as $i => $val) {
        $ph = ":pv_$i";
        $placeholders[] = $ph;
        $params[$ph] = $val;
    }
    $filtros[] = "ponto_venda IN (" . implode(',', $placeholders) . ")";
}

// Removido: Busca massiva de dados movida para AJAX
$dados = []; 
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ULO - Portal de conciliação Redecard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Definição do ThemeManager antes de carregar o app.js para garantir disponibilidade
        window.ThemeManager = {
            init() {
                const savedTheme = localStorage.getItem('theme') || 'light';
                this.setTheme(savedTheme);
            },
            toggle() {
                const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
                const newTheme = currentTheme === 'light' ? 'dark' : 'light';
                this.setTheme(newTheme);
            },
            setTheme(theme) {
                document.documentElement.setAttribute('data-theme', theme);
                localStorage.setItem('theme', theme);
                const iconSpan = document.getElementById('theme-icon');
                if (iconSpan) iconSpan.textContent = theme === 'light' ? '🌙' : '☀️';
            }
        };
        ThemeManager.init();
    </script>
    <script src="assets/js/app.js"></script>
</head>
</head>

<body>

<div id="loader">
  <div class="spinner-carvist"></div>
</div>

<div id="mensagem" class="mensagem-alerta" style="display: none;">
</div>

<nav class="top-bar">
    <div class="d-flex align-items-center">
        <img src="https://www.idinheiro.com.br/wp-content/uploads/2023/03/rede-logo-1.png" alt="Logo" class="top-bar-logo">
        <img src="https://fiqon.com.br/wp-content/uploads/2025/04/omie.png" alt="Logo" class="top-bar-logo">
        <span class="top-bar-title">Portal de Conciliação Redecard</span>
    </div>

    <div class="d-flex align-items-center gap-3">
      <button id="theme-toggle" class="theme-toggle" title="Alternar Tema" onclick="ThemeManager.toggle()">
          <span id="theme-icon">🌙</span>
      </button>
      <a href="logout.php" class="btn-carvist btn-carvist-danger btn-sm" style="padding: 5px 10px;">Sair</a>
    </div>
</nav>

<div class="container-carvist">
    <div class="card-carvist">
        <div class="section-title" style="border-bottom: 2px solid var(--primary-color); padding-bottom: 5px; margin-bottom: 15px;">
            FILTROS DE PESQUISA
        </div>

        <form id="form-filtros">
            <div class="filter-grid">
                <div class="filter-group">
                    <label>BUSCA POR NSU</label>
                    <input type="text" id="filtroNsu" class="form-control-carvist" placeholder="NSU ou NSU Parcela...">
                </div>

                <div class="filter-group">
                    <label>DATA REDE</label>
                    <input type="date" name="data_rede" class="form-control-carvist" value="<?= htmlspecialchars($_GET['data_rede'] ?? '') ?>">
                </div>

                <div class="filter-group">
                    <label>STATUS</label>
                    <select name="status[]" class="form-control-carvist" multiple style="height: 60px;">
                        <?php foreach ($statusOptions as $opt): ?>
                            <option value="<?= htmlspecialchars($opt['status']) ?>"
                                <?= in_array($opt['status'], $_GET['status'] ?? []) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($opt['status']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>PONTO DE VENDA</label>
                    <select name="ponto_venda[]" class="form-control-carvist" multiple style="height: 60px;">
                        <?php foreach ($pontoVendaOptions as $opt): ?>
                            <option value="<?= htmlspecialchars($opt['ponto_venda']) ?>"
                                <?= in_array($opt['ponto_venda'], $_GET['ponto_venda'] ?? []) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($opt['ponto_venda']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="d-flex align-items-end gap-2">
                    <button type="submit" class="btn-carvist btn-carvist-primary w-100">Filtrar</button>
                    <a href="index.php" class="btn-carvist btn-carvist-secondary w-100" style="text-decoration:none;">Limpar</a>
                </div>
            </div>
        </form>

        <div class="card-carvist" style="background-color: var(--row-even); padding: 15px; margin-bottom: 20px;">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="fw-bold mb-1" style="font-size: 11px;">STATUS (EM MASSA)</label>
                    <input type="text" id="massStatus" class="form-control-carvist" placeholder="Definir status...">
                </div>

                <div class="col-md-5">
                    <label class="fw-bold mb-1" style="font-size: 11px;">OBSERVAÇÃO (EM MASSA)</label>
                    <input type="text" id="massObs" class="form-control-carvist" placeholder="Definir observação...">
                </div>

                <div class="col-md-4 d-flex gap-2">
                    <button id="btnAplicarMassa" class="btn-carvist btn-carvist-primary btn-sm flex-grow-1">
                        Aplicar nos Selecionados
                    </button>
                    <button id="btnMarcarTodos" class="btn-carvist btn-carvist-secondary btn-sm">
                        Marcar Todos
                    </button>
                </div>
            </div>
        </div>

        <div class="section-title" style="border-bottom: 2px solid var(--primary-color); padding-bottom: 5px; margin-bottom: 15px;">
            LISTAGEM DE PARCELAS
        </div>

        <div class="table-responsive" style="border: 1px solid var(--border-color); border-radius: var(--radius); overflow: hidden;">
            <table id="tabela-redecard" class="table-carvist text-center">
                <thead>
                    <tr>
                        <th>Data Rede</th>
                        <th>Ponto de Venda</th>
                        <th>NSU</th>
                        <th>NSU Parcela</th>
                        <th width="200">Status</th>
                        <th width="250">Observação</th>
                        <th width="50">Ações</th>
                    </tr>
                </thead>
                <tbody id="corpo-tabela">
                    <!-- Carregado via AJAX -->
                </tbody>
            </table>
        </div>

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center mt-3 gap-3">
            <button id="btnSalvar" class="btn-carvist btn-carvist-success px-4">
                Salvar Selecionados
            </button>

            <div id="paginacao" class="d-flex align-items-center gap-3">
                <div id="info-paginacao" class="text-muted fw-bold" style="font-size: 11px;"></div>
                <div id="botoes-paginacao" class="d-flex gap-1"></div>
            </div>
        </div>
    </div>
</div>

  <footer><!--Desenvolvido por OtmizTech--></footer>

<script>
$(document).ready(function() {
    let paginaAtual = 1;
    const linhasPorPagina = 20;
    
    // Inicializar Tema
    // ThemeManager.init(); // Já inicializado no app.js
    
    // Função para mostrar mensagem
    function mostrarMensagem(tipo, texto) {
        const icon = tipo === 'success' ? '✅' : (tipo === 'danger' ? '❌' : '⚠️');
        $('#mensagem').html(`
            <div class="alert alert-${tipo} alert-dismissible fade show shadow border-0" role="alert">
                <div class="d-flex align-items-center gap-2">
                    <span>${icon}</span>
                    <div>${texto}</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" 
                    onclick="document.getElementById('mensagem').style.display='none';"></button>
            </div>
        `).fadeIn();
        
        setTimeout(() => {
            $('#mensagem').fadeOut();
        }, 5000);
    }

    // Função para escapar HTML e evitar XSS
    function escapeHTML(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function carregarDados() {
        $('#loader').fadeIn(200);
        
        const formData = $('#form-filtros').serializeArray();
        const params = {
            action: 'get_dados',
            page: paginaAtual,
            limit: linhasPorPagina,
            nsu: $('#filtroNsu').val()
        };
        
        formData.forEach(item => {
            if (item.value) {
                if (params[item.name]) {
                    if (!Array.isArray(params[item.name])) {
                        params[item.name] = [params[item.name]];
                    }
                    params[item.name].push(item.value);
                } else {
                    params[item.name] = item.value;
                }
            }
        });

        $.ajax({
            url: 'index.php',
            type: 'GET',
            data: params,
            dataType: 'json',
            success: function(response) {
                $('#loader').fadeOut(200);
                renderizarTabela(response.dados);
                renderizarPaginacao(response.total, response.pages);
            },
            error: function() {
                $('#loader').fadeOut(200);
                mostrarMensagem('danger', 'Erro ao carregar dados do servidor.');
            }
        });
    }

    function renderizarTabela(dados) {
        const corpo = $('#corpo-tabela');
        corpo.empty();
        
        if (dados.length === 0) {
            corpo.append('<tr><td colspan="7" class="py-5 text-muted">Nenhum registro encontrado para os filtros selecionados.</td></tr>');
            return;
        }

        dados.forEach(row => {
            corpo.append(`
                <tr class="linha-dados">
                    <td class="fw-bold">${escapeHTML(row.data_rede)}</td>
                    <td>${escapeHTML(row.ponto_venda)}</td>
                    <td>${escapeHTML(row.nsu)}</td>
                    <td>${escapeHTML(row.nsu_parcela)}</td>
                    <td>
                        <input type="text" class="form-control-carvist input-status" 
                            data-id="${row.id}" 
                            value="${escapeHTML(row.status)}"
                            placeholder="Status..."
                            style="border: none; background: transparent; text-align: center;">
                    </td>
                    <td>
                        <input type="text" class="form-control-carvist input-obs" 
                            data-id="${row.id}" 
                            value="${escapeHTML(row.observacao)}"
                            placeholder="Obs..."
                            style="border: none; background: transparent; text-align: center;">
                    </td>
                    <td>
                        <div class="form-check d-flex justify-content-center">
                            <input type="checkbox" class="form-check-input checkbox-salvar" 
                                data-id="${row.id}" style="cursor:pointer; width: 1.1rem; height: 1.1rem;">
                        </div>
                    </td>
                </tr>
            `);
        });
    }

    function renderizarPaginacao(total, totalPaginas) {
        $('#info-paginacao').html(`EXIBINDO <span class="text-primary">${total > 0 ? (paginaAtual-1)*linhasPorPagina + 1 : 0}</span>-<span class="text-primary">${Math.min(paginaAtual*linhasPorPagina, total)}</span> DE <span class="text-primary">${total}</span>`);
        
        const botoes = $('#botoes-paginacao');
        botoes.empty();

        if (totalPaginas <= 1) return;

        const btnAnterior = $('<button>').html('←').addClass('btn-carvist btn-carvist-secondary btn-sm').prop('disabled', paginaAtual === 1);
        btnAnterior.click(() => { if (paginaAtual > 1) { paginaAtual--; carregarDados(); } });
        botoes.append(btnAnterior);

        const start = Math.max(1, paginaAtual - 1);
        const end = Math.min(totalPaginas, paginaAtual + 1);
        
        if (start > 1) {
            const btnFirst = $('<button>').text('1').addClass('btn-carvist btn-carvist-secondary btn-sm');
            btnFirst.click(() => { paginaAtual = 1; carregarDados(); });
            botoes.append(btnFirst);
            if (start > 2) botoes.append('<span class="px-1 text-muted">...</span>');
        }

        for (let i = start; i <= end; i++) {
            const btn = $('<button>').text(i).addClass('btn-carvist ' + (i === paginaAtual ? 'btn-carvist-primary' : 'btn-carvist-secondary') + ' btn-sm');
            btn.click(() => { paginaAtual = i; carregarDados(); });
            botoes.append(btn);
        }

        if (end < totalPaginas) {
            if (end < totalPaginas - 1) botoes.append('<span class="px-1 text-muted">...</span>');
            const btnLast = $('<button>').text(totalPaginas).addClass('btn-carvist btn-carvist-secondary btn-sm');
            btnLast.click(() => { paginaAtual = totalPaginas; carregarDados(); });
            botoes.append(btnLast);
        }

        const btnProxima = $('<button>').html('→').addClass('btn-carvist btn-carvist-secondary btn-sm').prop('disabled', paginaAtual === totalPaginas);
        btnProxima.click(() => { if (paginaAtual < totalPaginas) { paginaAtual++; carregarDados(); } });
        botoes.append(btnProxima);
    }

    // Interceptar o submit do formulário de filtros
    $('#form-filtros').submit(function(e) {
        e.preventDefault();
        paginaAtual = 1;
        carregarDados();
    });

    let timeoutNsu = null;
    $('#filtroNsu').on('input', function() {
        clearTimeout(timeoutNsu);
        timeoutNsu = setTimeout(() => {
            paginaAtual = 1;
            carregarDados();
        }, 500);
    });

    $('#btnMarcarTodos').click(function() {
        const todosMarcados = $('.checkbox-salvar:checked').length === $('.checkbox-salvar').length;
        $('.checkbox-salvar').prop('checked', !todosMarcados);
        $(this).text(todosMarcados ? 'Marcar Todos' : 'Desmarcar Todos');
    });

    // Lógica de Preenchimento em Massa
    $('#btnAplicarMassa').click(function() {
        const selecionados = $('.checkbox-salvar:checked');
        const novoStatus = $('#massStatus').val().trim();
        const novaObs = $('#massObs').val().trim();

        if (selecionados.length === 0) {
            mostrarMensagem('warning', 'Selecione ao menos um item para aplicar as alterações em massa.');
            return;
        }

        if (novoStatus === '' && novaObs === '') {
            mostrarMensagem('warning', 'Preencha o Status ou a Observação para replicar nos selecionados.');
            return;
        }

        selecionados.each(function() {
            const id = $(this).data('id');
            const linha = $(this).closest('tr');
            
            if (novoStatus !== '') {
                linha.find('.input-status').val(novoStatus);
            }
            if (novaObs !== '') {
                linha.find('.input-obs').val(novaObs);
            }
        });

        mostrarMensagem('success', `Valores replicados para ${selecionados.length} item(ns). Não esqueça de salvar as alterações.`);
    });

    // Salvar os selecionados via AJAX
    $('#btnSalvar').click(function() {
        const selecionados = $('.checkbox-salvar:checked');
        
        if (selecionados.length === 0) {
            mostrarMensagem('warning', 'Selecione pelo menos um item para salvar as alterações.');
            return;
        }
        
        $('#loader').fadeIn(200);
        
        const itens = [];
        selecionados.each(function() {
            const id = $(this).data('id');
            const status = $(`.input-status[data-id="${id}"]`).val();
            const obs = $(`.input-obs[data-id="${id}"]`).val();
            
            itens.push({ id: id, status: status, obs: obs });
        });
        
        $.ajax({
            url: 'index.php',
            type: 'POST',
            data: {
                action: 'salvar_selecionados',
                itens: itens
            },
            dataType: 'json',
            success: function(response) {
                $('#loader').fadeOut(200);
                if (response.status === 'success') {
                    mostrarMensagem('success', response.message);
                    $('.checkbox-salvar:checked').prop('checked', false);
                    $('#btnMarcarTodos').text('Marcar Todos Visíveis');
                } else {
                    mostrarMensagem('danger', response.message);
                }
            },
            error: function() {
                $('#loader').fadeOut(200);
                mostrarMensagem('danger', 'Erro ao salvar as alterações. Verifique sua conexão.');
            }
        });
    });

    // Inicializar
    carregarDados();
});
</script>

</body>
</html>
<?php ob_end_flush(); ?>