<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/comum/painel.php';

painel_exigir_gerente();
painel_estrutura_inicio('Ajuda');
?>

<section class="panel ajuda">
    <h2>Como usar o SaborGest em 3 passos</h2>
    <ol class="passos-ajuda">
        <li><strong>Adicione a equipa.</strong> Vá a <a href="colaboradores.php">Colaboradores</a>, clique em "Adicionar" e preencha o nome, o código e o PIN de cada pessoa.</li>
        <li><strong>Planeie os turnos.</strong> Em <a href="turnos.php">Horários e turnos</a> escolha o colaborador, o tipo de horário (manhã, tarde...) e o dia.</li>
        <li><strong>Deixe a equipa picar o ponto.</strong> No telemóvel ou tablet do estabelecimento, cada colaborador escolhe o seu nome, escreve o PIN e carrega em "Entrada" ou "Saída".</li>
    </ol>
</section>

<section class="panel ajuda" id="quiosque">
    <h2>O quiosque (aplicação Android)</h2>
    <p>O quiosque é a aplicação Android utilizada no equipamento do estabelecimento. É onde os colaboradores fazem as picagens e, de acordo com o ecrã utilizado, também podem consultar informação de stock.</p>
    <ul>
        <li>Para entrar, o colaborador usa o <strong>PIN</strong> que a gerência lhe deu.</li>
        <li>A entrada só é aceite pouco antes de o turno começar.</li>
        <li>Se alguém se esquecer de picar a saída, o registo fica como <strong>"Por rever"</strong>. A gerência pode registar a saída em falta uma única vez e depois confirmar as horas em <a href="assiduidade.php">Picagens</a>.</li>
        <li>Antes de ser utilizado, o aparelho tem de ser registado em <a href="dispositivos.php">Dispositivos</a> e configurado com a chave própria desse equipamento.</li>
    </ul>
</section>

<section class="panel ajuda">
    <h2>O que significam os estados</h2>
    <table>
        <tbody>
            <tr><td><span class="estado aberta">Em serviço</span></td><td>O colaborador picou a entrada e ainda não saiu.</td></tr>
            <tr><td><span class="estado em_pausa">Em pausa</span></td><td>O colaborador está numa pausa.</td></tr>
            <tr><td><span class="estado fechada">Fechado</span></td><td>Entrada e saída registadas. Está tudo certo.</td></tr>
            <tr><td><span class="estado precisa_revisao">Por rever</span></td><td>Falta uma picagem ou há uma situação estranha. A gerência deve confirmar.</td></tr>
            <tr><td><span class="estado anulada">Anulado</span></td><td>O registo foi anulado e não conta para as horas.</td></tr>
        </tbody>
    </table>
</section>

<section class="panel ajuda">
    <h2>Perguntas frequentes</h2>
    <p>Juntámos num só sítio as respostas sobre a utilização do SaborGest, a aplicação Android, os dispositivos, os horários, as picagens, o stock e as notificações.</p>
    <p><a class="button" href="faq.php">Consultar o FAQ completo</a></p>
</section>

<?php painel_estrutura_fim(); ?>
