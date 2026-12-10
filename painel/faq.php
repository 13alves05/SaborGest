<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/comum/painel.php';

painel_exigir_gerente();
painel_estrutura_inicio('Perguntas frequentes');
?>

<section class="panel ajuda">
    <h2>Antes de começar</h2>
    <p>Este espaço reúne respostas às dúvidas mais comuns sobre o SaborGest. A ideia é simples: encontrar aqui o que precisas de saber para utilizar o sistema no dia a dia, sem ter de procurar instruções técnicas.</p>
    <p>Se uma opção não aparecer ou se uma operação não for aceite, confirma primeiro os passos abaixo. Algumas funcionalidades dependem da configuração feita por quem instalou o sistema.</p>
</section>

<section class="panel ajuda" id="primeiros-passos">
    <h2>Primeiros passos e acesso</h2>

    <details>
        <summary>O que é o SaborGest?</summary>
        <p>O SaborGest reúne ferramentas de apoio à gestão diária de um estabelecimento. A gerência pode organizar colaboradores e turnos, acompanhar picagens e horas, gerir pedidos de troca e controlar produtos e movimentos de stock. A equipa utiliza a aplicação Android do quiosque para as operações que lhe estão destinadas.</p>
    </details>

    <details>
        <summary>Como entro no painel Web?</summary>
        <p>Abre a página de início de sessão e utiliza o nome de utilizador e a palavra-passe da tua conta de gerência. Os colaboradores não utilizam esta conta: no quiosque Android entram com o respetivo código e PIN.</p>
    </details>

    <details>
        <summary>Não consigo iniciar sessão. O que devo verificar?</summary>
        <p>Confirma se estás a utilizar a conta certa, se o nome de utilizador e a palavra-passe estão corretos e se a tecla Caps Lock não está ativa. Se houver várias tentativas falhadas, o acesso pode ficar temporariamente bloqueado. Nesse caso, aguarda o período indicado e tenta novamente. Se o problema continuar, pede ajuda a quem administra a instalação.</p>
    </details>

    <details>
        <summary>Porque é que só vejo os dados de um estabelecimento?</summary>
        <p>As operações estão limitadas ao estabelecimento associado à tua sessão. Isto evita misturar colaboradores, horários, produtos e movimentos de locais diferentes. Se precisas de acesso a outro estabelecimento, a tua associação tem de ser configurada pela administração.</p>
    </details>
</section>

<section class="panel ajuda" id="dispositivos">
    <h2>Instalação e ligação do dispositivo Android</h2>

    <details>
        <summary>Quem faz a primeira ligação do tablet ou telemóvel?</summary>
        <p>A primeira configuração é feita por quem instala ou prepara o equipamento, com acesso ao painel Web da gerência. Depois de o dispositivo ficar registado e configurado, os colaboradores já podem utilizá-lo para picar o ponto.</p>
    </details>

    <details>
        <summary>Como se liga um novo dispositivo ao SaborGest?</summary>
        <ol>
            <li>No painel Web, abre <a href="dispositivos.php">Dispositivos</a>.</li>
            <li>Em «Registar tablet ou telemóvel», escreve uma identificação que te ajude a reconhecer o aparelho, por exemplo «Tablet do balcão».</li>
            <li>Deixa o campo «Chave existente» vazio e carrega em «Registar dispositivo».</li>
            <li>O SaborGest gera uma chave e apresenta-a uma única vez. Copia-a antes de saíres desta página.</li>
            <li>Abre a aplicação SaborGest no Android. No primeiro arranque, aparece o ecrã de configuração do quiosque. Introduz aí a chave gerada no painel.</li>
        </ol>
        <p>A chave identifica e autoriza aquele aparelho. Não é o PIN de um colaborador nem a palavra-passe da gerência. Guarda-a com cuidado: o painel não consegue voltar a mostrar a chave original.</p>
    </details>

    <details>
        <summary>Perdi a chave ou já não a tenho disponível. Posso recuperá-la?</summary>
        <p>Não. Por segurança, o servidor guarda apenas o hash da chave, não a chave original. Se a perdeste, abre <a href="dispositivos.php">Dispositivos</a>, revoga o registo antigo e cria um novo dispositivo. Depois introduz a nova chave na aplicação Android.</p>
    </details>

    <details>
        <summary>Posso utilizar mais do que um tablet?</summary>
        <p>Sim. Cada aparelho deve ter o seu próprio registo e a sua própria chave. Repete o processo de registo em <a href="dispositivos.php">Dispositivos</a> para cada tablet ou telemóvel que pretendas autorizar.</p>
    </details>

    <details>
        <summary>Um tablet foi perdido ou deixou de ser utilizado. O que faço?</summary>
        <p>Abre <a href="dispositivos.php">Dispositivos</a> e carrega em «Revogar» no aparelho em causa. A partir daí, o servidor deixa de aceitar os pedidos desse dispositivo, incluindo sessões de colaboradores que tenham sido iniciadas nele. Para o substituir, regista um novo aparelho com uma nova chave.</p>
    </details>

    <details>
        <summary>A aplicação Android não consegue ligar ao servidor. O que devo verificar?</summary>
        <p>Confirma se o equipamento tem ligação à Internet e se a aplicação está atualizada com a configuração correta do servidor. Se for um aparelho acabado de instalar, confirma também se a chave do dispositivo foi introduzida corretamente. Se continuar sem ligação, contacta quem preparou a instalação: o endereço da API e a configuração do servidor não devem ser alterados ao acaso.</p>
    </details>
</section>

<section class="panel ajuda" id="colaboradores">
    <h2>Colaboradores e picagens</h2>

    <details>
        <summary>Como adiciono uma pessoa à equipa?</summary>
        <p>Vai a <a href="colaboradores.php">Colaboradores</a> e escolhe a opção para adicionar. Preenche os dados pedidos e define o código e o PIN que a pessoa vai utilizar no quiosque. Entrega o PIN diretamente ao colaborador.</p>
    </details>

    <details>
        <summary>Como é que um colaborador pica o ponto?</summary>
        <p>No quiosque Android, o colaborador escolhe o seu nome, introduz o PIN de seis dígitos e utiliza a ação disponível, como «Entrada» ou «Saída». A picagem só fica concluída quando a aplicação recebe a confirmação do servidor.</p>
    </details>

    <details>
        <summary>Esqueci-me do PIN. Como posso obter outro?</summary>
        <p>Pede à gerência para abrir a ficha em <a href="colaboradores.php">Colaboradores</a> e definir um PIN novo. Não uses o PIN de outra pessoa.</p>
    </details>

    <details>
        <summary>Porque é que a entrada não é aceite?</summary>
        <p>Confirma se escolheste o teu nome e introduziste o PIN correto. A entrada também depende de existir um turno elegível: não é aceite em qualquer altura do dia. Se o problema persistir, pede à gerência que confirme o horário atribuído.</p>
    </details>

    <details>
        <summary>O que significa «Por rever»?</summary>
        <p>Significa que há uma situação que precisa de confirmação da gerência, por exemplo uma saída em falta ou um registo fora das condições esperadas. A gerência pode consultar o caso em <a href="assiduidade.php">Picagens</a> e tratar a situação através das opções disponíveis.</p>
    </details>

    <details>
        <summary>Um colaborador esqueceu-se de registar a saída. É possível corrigir?</summary>
        <p>Sim, a gerência pode registar a saída em falta uma única vez e depois confirmar as horas em <a href="assiduidade.php">Picagens</a>. O sistema mantém o registo da intervenção. Não é possível alterar livremente uma entrada ou uma saída que já tenha sido registada.</p>
    </details>

    <details>
        <summary>Posso apagar um colaborador que já saiu da empresa?</summary>
        <p>Quando alguém deixa de fazer parte da equipa, utiliza «Desativar» em <a href="colaboradores.php">Colaboradores</a>. Assim, a pessoa deixa de estar disponível para novos turnos, mas o histórico de trabalho fica preservado.</p>
    </details>
</section>

<section class="panel ajuda" id="horarios">
    <h2>Horários, assiduidade e trocas</h2>

    <details>
        <summary>Como crio um horário?</summary>
        <p>Abre <a href="turnos.php">Horários e turnos</a>, escolhe o colaborador, o dia e o tipo de horário. Confirma as horas e os restantes dados antes de guardar. Se o horário não corresponder às opções habituais, utiliza o tipo personalizado quando estiver disponível.</p>
    </details>

    <details>
        <summary>O que quer dizer «Precisa de revisão» num horário?</summary>
        <p>É um aviso para a gerência confirmar o horário, por exemplo por causa de uma pausa ou de um período de descanso. Não é um parecer jurídico nem substitui a análise das regras aplicáveis ao estabelecimento. Se existir uma exceção válida, regista a justificação pedida pelo sistema.</p>
    </details>

    <details>
        <summary>Como funciona uma troca de turnos?</summary>
        <p>Os colaboradores podem apresentar pedidos de troca através da aplicação, quando a opção está disponível para ambos os turnos. O pedido fica em <a href="trocas.php">Trocas de turnos</a>, onde a gerência o pode aprovar ou rejeitar. Um pedido enviado não significa que a troca já esteja aprovada.</p>
    </details>

    <details>
        <summary>Onde consulto as horas trabalhadas?</summary>
        <p>Utiliza <a href="horas.php">Relatório de horas</a> para consultar os valores apurados. Confirma primeiro se existem picagens «Por rever», porque esses registos podem precisar de validação da gerência.</p>
    </details>
</section>

<section class="panel ajuda" id="stock">
    <h2>Stock e produtos</h2>

    <details>
        <summary>Como registo um produto?</summary>
        <p>Na página <a href="stock.php">Stock e produtos</a>, preenche o nome, escolhe a unidade e indica a quantidade inicial e o valor a partir do qual queres receber um alerta de stock baixo. A categoria e o código de barras são opcionais. No fim, carrega em «Guardar produto».</p>
    </details>

    <details>
        <summary>O que acontece se registar um produto com quantidade inicial igual a zero?</summary>
        <p>O produto fica criado com stock a zero. Não é criado um movimento de entrada inicial. Quando receberes esse produto, regista uma entrada de stock.</p>
    </details>

    <details>
        <summary>Que unidades posso utilizar?</summary>
        <p>Podes escolher unidades (un), quilogramas (kg), gramas (g), litros (l) ou mililitros (ml). O SaborGest apresenta os totais separados por unidade, para não somar, por exemplo, litros com unidades.</p>
    </details>

    <details>
        <summary>O painel Web abre a câmara para ler o código de barras?</summary>
        <p>Não. Na página Web, o código de barras é introduzido manualmente no registo do produto. A leitura pela câmara está disponível na aplicação Android para consultar um produto pelo código de barras; essa consulta não cria produtos nem altera o stock.</p>
    </details>

    <details>
        <summary>Já existe um produto com esse código de barras. Posso registá-lo outra vez?</summary>
        <p>Não. O código de barras não pode estar repetido no mesmo estabelecimento, mesmo que o produto anterior esteja inativo. Pesquisa o produto existente e utiliza-o para continuar a gerir o stock.</p>
    </details>

    <details>
        <summary>Como registo uma entrada, uma saída ou um desperdício?</summary>
        <p>Na lista de produtos de <a href="stock.php">Stock e produtos</a>, escolhe o produto e regista o movimento correspondente. Uma entrada aumenta a quantidade; uma saída reduz o stock; um desperdício regista uma perda. O sistema guarda o movimento e o respetivo histórico.</p>
    </details>

    <details>
        <summary>Para que serve um ajuste?</summary>
        <p>O ajuste serve para corrigir a quantidade total existente, por exemplo depois de uma contagem física. Ao contrário de uma entrada ou saída, indicas a quantidade final que deve ficar registada. Pode ser zero.</p>
    </details>

    <details>
        <summary>Porque não consigo registar uma saída?</summary>
        <p>Uma saída ou um desperdício não podem deixar o stock negativo. Confirma a quantidade disponível e o valor que estás a tentar retirar. Se a contagem real estiver diferente, a gerência pode fazer um ajuste ao stock.</p>
    </details>

    <details>
        <summary>Como funciona o alerta de stock baixo?</summary>
        <p>Cada produto tem um limite mínimo. Quando a quantidade fica igual ou inferior a esse valor, aparece na zona de stock baixo e na lista de compras. O alerta push é enviado quando o produto passa de uma quantidade acima do mínimo para uma quantidade igual ou inferior ao mínimo. Um produto criado logo abaixo do limite também pode gerar esse alerta.</p>
    </details>
</section>

<section class="panel ajuda" id="notificacoes">
    <h2>Notificações</h2>

    <details>
        <summary>Qual é a diferença entre o alerta na página e uma notificação push?</summary>
        <p>O alerta na página aparece sempre que consultas o stock. A notificação push permite receber um aviso do navegador mesmo sem teres a página de stock aberta. Para funcionar, precisa de HTTPS, suporte do navegador, autorização do utilizador, subscrição do dispositivo e chaves VAPID configuradas no servidor.</p>
    </details>

    <details>
        <summary>Carrego em «Ativar notificações push», mas aparece «Configure primeiro as chaves VAPID no servidor». O que faço?</summary>
        <p>Essa mensagem significa que falta configurar o envio no servidor. Não é algo que consigas resolver apenas nas definições do telemóvel ou do navegador. Pede a quem administra a instalação para configurar as chaves VAPID. A chave privada deve permanecer no servidor e nunca deve ser partilhada.</p>
    </details>

    <details>
        <summary>Tenho de autorizar as notificações em cada aparelho?</summary>
        <p>Sim. A autorização e a subscrição pertencem ao navegador e ao dispositivo em que as ativaste. Se utilizares outro navegador ou outro aparelho, tens de repetir o processo nesse equipamento.</p>
    </details>

    <details>
        <summary>As notificações push funcionam no iPhone?</summary>
        <p>O suporte depende da versão do iOS e da forma como o site é utilizado. Em algumas versões é necessário adicionar o site ao ecrã principal. Mesmo assim, é preciso autorizar as notificações nesse dispositivo.</p>
    </details>

    <details>
        <summary>As notificações internas da aplicação Android são a mesma coisa?</summary>
        <p>Não. As notificações internas da equipa são sincronizadas pela aplicação quando existe uma sessão válida. Não correspondem a uma entrega remota em tempo real com a aplicação fechada. As notificações push desta página dizem respeito aos alertas de stock enviados para os navegadores da gerência.</p>
    </details>
</section>

<section class="panel ajuda" id="seguranca">
    <h2>Segurança e privacidade</h2>

    <details>
        <summary>Devo partilhar a minha palavra-passe ou o PIN?</summary>
        <p>Não. Cada pessoa deve utilizar as suas próprias credenciais. A palavra-passe da gerência e o PIN do colaborador têm funções diferentes e não devem ser partilhados.</p>
    </details>

    <details>
        <summary>O que acontece quando um dispositivo é revogado?</summary>
        <p>O servidor deixa de aceitar os pedidos desse aparelho. As sessões de colaboradores iniciadas nesse tablet também deixam de ser válidas. Se o equipamento voltar a ser utilizado, terá de ser registado com uma nova chave.</p>
    </details>

    <details>
        <summary>O meu estabelecimento consegue ver os dados de outro?</summary>
        <p>Não através da utilização normal da conta. As consultas e operações são limitadas ao estabelecimento associado à sessão. Se encontrares dados que não reconheces, termina a sessão e informa a pessoa responsável pela instalação.</p>
    </details>
</section>

<section class="panel ajuda" id="problemas">
    <h2>Quando alguma coisa não funciona</h2>

    <details>
        <summary>A página não carrega ou apresenta um erro.</summary>
        <p>Atualiza a página e confirma se continuas ligado à Internet. Se o erro aparecer novamente, guarda a mensagem apresentada e informa a pessoa responsável pelo sistema. Não alteres ficheiros de configuração nem repitas operações de instalação por tentativa e erro.</p>
    </details>

    <details>
        <summary>Guardei uma operação, mas não sei se ficou registada.</summary>
        <p>Antes de repetir, volta à lista ou ao histórico e confirma se a operação já aparece. Isto é especialmente importante nos movimentos de stock: se a aplicação Android indicar que existe uma operação pendente, segue a opção de repetição apresentada pela própria aplicação e não cries manualmente um segundo movimento.</p>
    </details>

    <details>
        <summary>Continuo sem conseguir resolver o problema. A quem devo pedir ajuda?</summary>
        <p>Contacta a pessoa responsável pela instalação do SaborGest e indica em que página estavas, o que estavas a tentar fazer e a mensagem que apareceu. Não envies palavras-passe, PINs, chaves de dispositivos, tokens ou a chave privada VAPID.</p>
    </details>
</section>

<section class="panel ajuda">
    <h2>Precisas de voltar ao painel?</h2>
    <p>Quando terminares de consultar estas respostas, podes regressar à <a href="ajuda.php">página de Ajuda</a> ou continuar diretamente para <a href="stock.php">Stock e produtos</a>, <a href="colaboradores.php">Colaboradores</a> ou <a href="dispositivos.php">Dispositivos</a>.</p>
</section>

<?php painel_estrutura_fim(); ?>
