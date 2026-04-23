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

// Processamento de atualização via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'salvar_selecionados') {
    $response = ['status' => 'error', 'message' => 'Nenhum item selecionado'];
    
    if (!empty($_POST['itens'])) {
        $sucesso = true;
        $total = 0;
        
        foreach ($_POST['itens'] as $item) {
            $id = $item['id'] ?? 0;
            $status = $item['status'] ?? '';
            $observacao = $item['obs'] ?? '';
            
            if ($id > 0) {
                try {
                    $updateSql = "UPDATE redecard SET status = :status, observacao = :observacao WHERE id = :id";
                    $stmt = $pdo->prepare($updateSql);
                    $stmt->execute([
                        ':status' => $status,
                        ':observacao' => $observacao,
                        ':id' => $id
                    ]);
                    $total++;
                } catch (Exception $e) {
                    $sucesso = false;
                    error_log("Erro ao salvar item ID $id: " . $e->getMessage());
                }
            }
        }
        
        if ($sucesso) {
            $response = ['status' => 'success', 'message' => "Foram atualizados $total registro(s) com sucesso."];
        } else {
            $response = ['status' => 'error', 'message' => 'Ocorreu um erro ao salvar alguns itens.'];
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

// Monta SQL
$sql = "SELECT * FROM redecard";
if (!empty($filtros)) {
    $sql .= " WHERE " . implode(" AND ", $filtros);
}

// Definir ordenação padrão
$sql .= " ORDER BY data_rede DESC";

// Executa com PDO
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$dados = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>ULO - Portal de conciliação Redecard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <style>
        body { background: #EDF1F5; padding-bottom: 60px; }
        .filter-box, .table-box {
        background: #F9F9F9;
        border: 1px solid #dee2e6;
        border-radius: .5rem;
        padding: 1rem;
        box-shadow: 0 .125rem .25rem rgba(0,0,0,.075);
        margin-bottom: 1.5rem;
        }
        .filter-box-sradius {
        background: #fff;
        border: 1px solid #dee2e6;
        padding: 0.5rem 1rem;
        margin-bottom: 1rem;
        margin-bottom: 1.0rem;
        text-align: center;
        }
        .box-title {
        background: #ec7000;
        border: 1px solid rgb(252, 134, 25); /* Corrigido: faltava espaço após 'solid' */
        padding: 0.5rem 1rem; /* Reduzi o padding vertical */
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        margin-bottom: 1rem;  /* Também reduzi o espaçamento abaixo */
        text-align: center;
        }
        .box-title-filter {
        background: #282828;
        border: 1px solid rgb(252, 134, 25); /* Corrigido: faltava espaço após 'solid' */
        text-align: center;
        }
        .box-title-filter label{
        color: white;
        }

        table { border-radius: .375rem; overflow: hidden; }
        thead th { background-color: #e9ecef; font-weight: 600; }
        footer {
        bottom: 0; left: 0; width: 100%;
        background: #f8f9fa; border-top: 1px solid #dee2e6;
        text-align: center; padding: .5rem 0; font-size: .9rem;
        }
        #loader {
        position: fixed; z-index: 9999; top:0; left:0;
        width:100vw; height:100vh;
        background: rgba(255,255,255,.9);
        display:flex; align-items:center; justify-content:center;
        }
        .spinner {
        border:6px solid #ccc;
        border-top:6px solid #007bff;
        border-radius:50%;
        width:50px; height:50px;
        animation:spin .8s linear infinite;
        }
        .navbar-title {
        position: absolute;
        left: 50%;
        transform: translateX(-50%);
        font-weight: bold;
        }
        .box-title h5 {
        color: white;
        }
        @keyframes spin { to{ transform:rotate(360deg); } }
        .mensagem-alerta { position:fixed; top:20px; right:20px; z-index:1050; min-width:300px; }
  </style>
</head>
</head>

<body>

<div id="loader">
  <div class="spinner"></div>
</div>

<div id="mensagem" class="mensagem-alerta" style="display: none;">
</div>

<nav class="navbar navbar-light bg-white shadow-sm mb-4">
  <div class="container-fluid d-flex justify-content-between align-items-center">

    <!-- Div para centralizar as imagens -->
    <div class="d-flex justify-content-center flex-grow-1">
      <div class="d-flex align-items-center gap-3">
        <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSpKsyOF0cBgalW0SuUd4zmK6OdvvALuEHUTg&s" alt="Imagem 1" style="height: 30px;">
        <img src="https://icones.pro/wp-content/uploads/2021/06/icone-fleche-droite-orange.png" alt="Imagem 2" style="height: 30px;">
        <img src="https://www.anamid.com.br/wp-content/uploads/2022/09/logo-omie-institucional.png" alt="Imagem 3" style="height: 30px;">
      </div>
    </div>

    <!-- Botão Sair à direita -->
    <div>
      <a href="logout.php" class="btn btn-outline-danger">Sair</a>
    </div>

  </div>
</nav>



<div class="container">
    <div class="filter-box">
        <div class="box-title">
            <h5>
                <img src="https://cdn-icons-png.flaticon.com/512/107/107799.png" alt="Ícone" style="height: 16px; vertical-align: middle; margin-right: 1px; filter: brightness(0) invert(1);">
                FILTROS
            </h5>
        </div>

        <div class="filter-box-sradius">
            <form class="row g-3 mb-4" method="GET">
                <div class="col-md-3">
                    <div class="box-title-filter">
                        <label class="form-label fw-bold">DATA REDE</label>
                    </div>  
                    <input type="date" name="data_rede" class="form-control" value="<?= htmlspecialchars($_GET['data_rede'] ?? '') ?>">
                </div>

                <div class="col-md-3">
                    <div class="box-title-filter">
                        <label class="form-label fw-bold">STATUS</label>
                    </div>
                    <select name="status[]" class="form-control" multiple>
                        <?php foreach ($statusOptions as $opt): ?>
                            <option value="<?= htmlspecialchars($opt['status']) ?>"
                                <?= in_array($opt['status'], $_GET['status'] ?? []) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($opt['status']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <div class="box-title-filter">
                        <label class="form-label fw-bold">PONTO DE VENDA</label>
                    </div>
                    <select name="ponto_venda[]" class="form-control" multiple>
                        <?php foreach ($pontoVendaOptions as $opt): ?>
                            <option value="<?= htmlspecialchars($opt['ponto_venda']) ?>"
                                <?= in_array($opt['ponto_venda'], $_GET['ponto_venda'] ?? []) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($opt['ponto_venda']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3 align-self-end">
                    <button type="submit" class="btn btn-primary">Filtrar</button>
                    <a href="index.php" class="btn btn-secondary">Limpar</a>
                </div>
            </form>
        </div>

        <div class="row mb-3">
            <div class="col-md-3">
                <label class="form-label">Buscar por NSU</label>
                <input type="text" id="filtroNsu" class="form-control" placeholder="Digite o NSU">
            </div>
            <div class="col-md-3 align-self-end">
                <button id="btnMarcarTodos" class="btn btn-outline-primary">Marcar Todos Visíveis</button>
            </div>
        </div>


        <div class="box-title">
                <h5>PARCELAS</h5>
        </div>
        <div class="table-box">
            <div class="table-responsive">
                <table id="tabela-redecard" class="table table-sm table-bordered border-Secondary table-hover text-center">
                    <thead class="table-dark">
                        <tr>
                            <th>Data Rede</th>
                            <th>Ponto de Venda</th>
                            <th>NSU</th>
                            <th>NSU_Parcela</th>
                            <th>Status</th>
                            <th>Observação</th>
                            <th>Ações</th>
                        </tr>
                    </thead>

                    <tbody class="table-striped">
                        <?php foreach ($dados as $row): ?>
                            <tr class="linha-dados">
                                <td><?= htmlspecialchars($row['data_rede']) ?></td>
                                <td><?= htmlspecialchars($row['ponto_venda']) ?></td>
                                <td><?= htmlspecialchars($row['nsu']) ?></td>
                                <td><?= htmlspecialchars($row['nsu_parcela']) ?></td>
                                <td>
                                    <input type="text" class="form-control input-status" 
                                        data-id="<?= $row['id'] ?>" 
                                        value="<?= htmlspecialchars($row['status'] ?? '') ?>">
                                </td>
                                <td>
                                    <input type="text" class="form-control input-obs" 
                                        data-id="<?= $row['id'] ?>" 
                                        value="<?= htmlspecialchars($row['observacao'] ?? '') ?>">
                                </td>
                                <td>
                                    <input type="checkbox" class="checkbox-salvar" 
                                        data-id="<?= $row['id'] ?>">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <button id="btnSalvar" class="btn btn-success mb-3">Salvar Selecionados</button>

            <div id="paginacao" class="mt-3"></div>
            </div>
        </div>
    </div>

  <footer><!--Desenvolvido por OtmizTech--></footer>

<script>
$(document).ready(function() {
    // Esconder o loader quando a página estiver carregada
    $('#loader').hide();
    
    const todasLinhas = Array.from(document.querySelectorAll('.linha-dados'));
    const linhasPorPagina = 10;
    let paginaAtual = 1;
    
    // Função para mostrar mensagem
    function mostrarMensagem(tipo, texto) {
        $('#mensagem').html(`
            <div class="alert alert-${tipo} alert-dismissible fade show" role="alert">
                ${texto}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" 
                    onclick="document.getElementById('mensagem').style.display='none';"></button>
            </div>
        `).show();
        
        // Esconder a mensagem após 5 segundos
        setTimeout(() => {
            $('#mensagem').fadeOut();
        }, 5000);
    }

    // Salvar os selecionados via AJAX
    $('#btnSalvar').click(function() {
        const selecionados = $('.checkbox-salvar:checked');
        
        if (selecionados.length === 0) {
            mostrarMensagem('warning', 'Selecione pelo menos um item para salvar.');
            return;
        }
        
        $('#loader').show();
        
        // Preparar os dados para envio
        const itens = [];
        selecionados.each(function() {
            const id = $(this).data('id');
            const status = $(`.input-status[data-id="${id}"]`).val();
            const obs = $(`.input-obs[data-id="${id}"]`).val();
            
            itens.push({
                id: id,
                status: status,
                obs: obs
            });
        });
        
        // Enviar via AJAX
        $.ajax({
            url: 'index.php',
            type: 'POST',
            data: {
                action: 'salvar_selecionados',
                itens: itens
            },
            dataType: 'json',
            success: function(response) {
                $('#loader').hide();
                
                if (response.status === 'success') {
                    mostrarMensagem('success', response.message);
                    // Desmarcar os checkboxes
                    $('.checkbox-salvar:checked').prop('checked', false);
                } else {
                    mostrarMensagem('danger', response.message);
                }
            },
            error: function() {
                $('#loader').hide();
                mostrarMensagem('danger', 'Erro ao processar a requisição.');
            }
        });
    });

    // Filtro de NSU
    function filtrarLinhas() {
        const filtro = $('#filtroNsu').val().toLowerCase();
        return todasLinhas.filter(linha => {
            const colunaNsu = linha.querySelector('td:nth-child(4)');
            const colunaNsuParcela = linha.querySelector('td:nth-child(5)');
            return (colunaNsu && colunaNsu.textContent.toLowerCase().includes(filtro)) || 
                   (colunaNsuParcela && colunaNsuParcela.textContent.toLowerCase().includes(filtro));
        });
    }

    function mostrarPagina(linhasFiltradas) {
        const inicio = (paginaAtual - 1) * linhasPorPagina;
        const fim = inicio + linhasPorPagina;

        todasLinhas.forEach(l => l.style.display = 'none');
        linhasFiltradas.slice(inicio, fim).forEach(l => l.style.display = '');
    }

    function criarPaginacao(linhasFiltradas) {
        const totalPaginas = Math.ceil(linhasFiltradas.length / linhasPorPagina);
        const paginacaoDiv = document.getElementById('paginacao');
        paginacaoDiv.innerHTML = '';

        if (totalPaginas <= 1) return;

        // Botão "Anterior"
        const btnAnterior = document.createElement('button');
        btnAnterior.textContent = '←';
        btnAnterior.className = 'btn btn-sm btn-light me-1';
        btnAnterior.disabled = paginaAtual === 1;
        btnAnterior.onclick = () => {
            if (paginaAtual > 1) {
                paginaAtual--;
                atualizarTabela();
            }
        };
        paginacaoDiv.appendChild(btnAnterior);

        // Mostrar máx 5 páginas
        const start = Math.max(1, paginaAtual - 2);
        const end = Math.min(totalPaginas, paginaAtual + 2);
        for (let i = start; i <= end; i++) {
            const btn = document.createElement('button');
            btn.textContent = i;
            btn.className = 'btn btn-sm ' + (i === paginaAtual ? 'btn-primary' : 'btn-light');
            btn.onclick = () => {
                paginaAtual = i;
                atualizarTabela();
            };
            paginacaoDiv.appendChild(btn);
        }

        // Botão "Próxima"
        const btnProxima = document.createElement('button');
        btnProxima.textContent = '→';
        btnProxima.className = 'btn btn-sm btn-light ms-1';
        btnProxima.disabled = paginaAtual === totalPaginas;
        btnProxima.onclick = () => {
            if (paginaAtual < totalPaginas) {
                paginaAtual++;
                atualizarTabela();
            }
        };
        paginacaoDiv.appendChild(btnProxima);
    }

    function atualizarTabela() {
        const filtradas = filtrarLinhas();
        paginaAtual = Math.min(paginaAtual, Math.ceil(filtradas.length / linhasPorPagina) || 1);
        mostrarPagina(filtradas);
        criarPaginacao(filtradas);
    }

    $('#filtroNsu').on('input', function() {
        paginaAtual = 1;
        atualizarTabela();
    });
    
    // Botão para marcar todos visíveis
    $('#btnMarcarTodos').click(function() {
        const filtradas = filtrarLinhas();
        const inicio = (paginaAtual - 1) * linhasPorPagina;
        const fim = inicio + linhasPorPagina;
        
        filtradas.slice(inicio, fim).forEach(linha => {
            $(linha).find('.checkbox-salvar').prop('checked', true);
        });
    });

    // Inicializar a tabela
    atualizarTabela();
});
</script>

</body>
</html>
<?php ob_end_flush(); ?>