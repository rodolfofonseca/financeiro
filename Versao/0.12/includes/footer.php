<div class="modal fade" id="modalDetalhesNotificacao" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-bell me-2"></i>
                    Detalhes da notificação
                </h5>
            </div>
            <div class="modal-body">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <img src="<?php echo AVATAR; ?>" class="avatar-md rounded-circle">
                    <div>
                        <strong id="modalUsuario"></strong>
                        <div class="text-muted small" id="modalData"></div>
                    </div>
                </div>
                <hr>
                <p class="text-muted small mb-1">Mensagem:</p>
                <div id="modalDescricao" class="text-wrap"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    Fechar
                </button>
            </div>

        </div>
    </div>
</div>
<footer class="bg-white border-top py-3 px-4">
    <div class="d-flex justify-content-between">
        <?php
        $ano_atual = $data->format('Y');
        if ($ano_atual == 2026) {
            echo "<p class='text-dark mb-0'>&copy; 2026 <a href='javascript:void(0);' class='link-primary'>RAVF Corp</a>, Todos os direitos reservados</p>";
        } else {
            echo "<p class='text-dark mb-0'>&copy; 2026-" . $ano_atual . " <a href='javascript:void(0);' class='link-primary'>RAVF Corp</a>, Todos os direitos reservados</p>";
        }
        ?>

        <p class="text-dark">Versão : <?php echo $versao_sistema; ?></p>
    </div>

</footer>
</div>
</div>
<script src="js/jquery-3.7.1.min.js"></script>
<script src="js/bootstrap.bundle.min.js"></script>
<script src="js/script.js"></script>
<script src="js/alerta.js?v=<?php echo fileatime('js/alerta.js'); ?>"></script>
<script src="js/simplebar.min.js"></script>
<script src="js/feather.min.js"></script>
<script src="js/select2.min.js"></script>
<script src="js/moment.min.js"></script>
<script src="js/daterangepicker.js"></script>
<script src="js/chart.min.js"></script>
<script src="js/chart-data.js"></script>
<script src="js/apexcharts.min.js"></script>
<script src="js/chart-dataapex.js"></script>
<script src="js/bootstrap-tagsinput.js"></script>
<script src="js/c3.min.js"></script>
<script src="js/d3.v5.min.js"></script>
<script>
    /**
     * Função responsável por abrir o modal de notificação
     * @param {*} id
     * @param {*} usuario
     * @oaram {*} descricao 
     * @param {*} data
     */
    function abrirNotificacao(id, usuario, descricao, data) {

        document.getElementById('modalUsuario').textContent = usuario;
        document.getElementById('modalDescricao').textContent = descricao;
        document.getElementById('modalData').textContent = data;

        const modal = new bootstrap.Modal(
            document.getElementById('modalDetalhesNotificacao')
        );

        modal.show();

        sistema.request.post('/notificacao.php', {'rota': 'marcar_como_lida', 'codigo_notificacao': id}, function(retorno){}, false);
    }

    document.addEventListener('DOMContentLoaded', function () {
        $('.select2').select2();
    });
    document.querySelector("#loader").style.display = "none";
</script>

</body>

</html>