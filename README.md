# Instalação

Este projeto usa **variáveis de ambiente** para configuração.

## Desenvolvimento local

1) Crie um arquivo dentro de classe chamado de configuracao.php com os seguintes dados

<?php
define('HOST', 'host_name');
define('BANCO', 'nome_do_banco_de_dados');
define('USUARIO', 'usuario');
define('SENHA', 'senha');
define('PORTA', porta);
?>

troque os dados pelos seus

2) Execute os scripts de atualização na pasta `Versao/` quando necessário.

## Docker (desenvolvimento local)

Este repositório inclui uma configuração Docker que executa:
- PHP + Apache (servindo a raiz deste repositório)
- posgres

### Início rápido

1) Inicie os containers:

```bash
docker compose up --build
```

2) Abra:
- `http://localhost:8080/`


### Persistência de uploads

Os uploads ficam em `anexos/`. O Docker Compose usa um volume nomeado para `/var/www/html/anexos` para que os arquivos enviados persistam entre reinicializações/rebuilds.

# financeiro
Sistema de controle financeiro para pessoas físicas e jurídicas

## ATUALIZAÇÃO alfa 0.12.1.1 LANÇAMENTO 10/12/2026
Correção do email para calcular as contas de forma correta
Correção na dashboard na forma como mostra o nome, para não bugar em 01/01/2027

## ATUALIZAÇÃO alfa 0.12.1.0 LANÇAMENTO 05/12/2026
Desenvolvido sistema de envio de email das contas vencidas

## ATUALIZAÇÃO alfa 0.12.1
Correção de emergência do campo de datas.

## ATUALIZAÇÃO alfa 0.12.0
Desenvolvimento de botão para ver a conta quando ela está dentro do modal de contas vencidas
Remoção definitiva das rotas de exclusão de contas
Começo da transição das telas para funcionar em dispositivos móveis
Alteração da forma como é cadastrado as contas recorrentes, trazendo maior facilidade
Desenvolvimento de sistema de atualização.

## ATUALIZAÇÃO alfa 0.11 LANÇAMENTO 07/11/20216
Desenvolvimento de cron para o dashboard deixando o mesmo mais rápido
Começo do desenvolvimento da versão desktop
Desenvolvimento do módulo de cartão de crédito e de pedidos

## ATUALIZAÇÃO alfa 0.10.1 LANÇAMENTO 03/10/2026
Correção no módulo de contas pagar receber que não atualizava a página 

## ATUALIZAÇÃO alfa 0.10 LANÇAMENTO 01/10/2026
Correção do dashboard para mostrar o valor das contas canceladas.
Alteração para mostrar o nome do fornecedor nas contas
Criação de ação para cancelar a conta diretamente pela tabela
Correção para mostrar as informações da conta e do fornecedor no caso de edição
Desenvolvimento de módulo de histórico de ações da conta para rastreabilidade de alterações.
Criação de alerta ao usuário, informando quando novas funcionalidades estiverem liberadas
Correção do sistema de upload de fotos das contas

## ATUALIZAÇÃO alfa 0.9 LANÇAMENTO 31/08/2026
Correção de Bugs
Alteração da forma como o sistema apresenta as contas a pagar e a receber
Correção do sistema de salvar foto do avatar

## ATUALIZAÇÃO alfa 0.8 LANÇAMENTO 01/08/2026
Correção de Bugs

## ATUALIZAÇÃO alfa 0.7 LANÇAMENTO 02/07/2026
Correção do Fechamento contábil para calcular o fechamento de forma correta

## ATUALIZAÇÃO alfa 0.6.2 LANÇAMENTO 30/06/2026
Correção dos lançamentos de movimentações, para deixar o saldo da conta ficar negativo <br/>
Correção de relatórios do excell<br/>
Correção de baixa nas contas<br/>
Correção dos relatórios do excell<br/>

## ATUALIZAÇÃO alfa 0.6.1 LANÇAMENTO 21/06/2026
Correção de pequenos bugs

## ATUALIZAÇÃO 0.6 LANÇAMENTO 20/06/2026
Troca do banco de dados para o postgres

## ATUALIZAÇÃO 0.5 LANÇAMENTO 03/06/2026
Correção de alguns bugs de banco de dados
Atualização de visual para carregamento de produtos
Correção do cadastro de notas fiscais

## ATUALIZAÇÃO 0.4 LANÇAMENTO 26/05/2026
Desenvolviemnto de novos realtórios na dashboard
Correção da função de marcar as contas como vencidas quando chega o horário
Adição de filtro para pesquisa e extratos
Correção da função de baixar o extrato para gerar contas automáticas
Adição de relatório em excell nas movimentações, cadastros e contas
Adição na dashboard e nas contas de contas vencidas

## ATUALIZAÇÃO 0.3 LANÇAMENTO 01/05/2026
Correção do módulo de alterar salário do colaborador, para não trocar mais a senha, quando altera o salário
Colocado icone de sino no sistema de notificações.
Desenvolvido sistema para o usuário realizar a troca da senha caso tenha esquecido, através do email... Caso o email exista cadastrado dentro do sistema é realizada a troca da senha.
Realizado a troca das mensagens para quando o sistema não encontra um cep
Adicionado no módulo de contas_pagar_receber sistema para adicioanr cliente/fornecedor as contas
Correção do fechamento contábil, antes quando a empresa fechava no negativo não ficava ( - ) o valor.
No módulo de contas a pagar e receber colocado para ter o fornecedor e os boletos e comprovantes de pagamentos
Validado para não deixar ir para o backend caso o email informado no cadastro seja vazio
Validado o fechamento contábil geral para quando o resultado for negativo ele salvar negativo
Colocado sistema de assinatura do extrato
No sistema de cadastro de clientes/fornecedor colocado campo no filtro para diferenciar o tipo de cadastro, assim como na tabela para diferenciar a pesquisa
Correção do sistema de movimentações, para fazer o cálculo de forma correta
Desenvolvido módulo de cadastro de produtos
Desenvolvido sistema de vincular as contas ao fornecedor, para o módulo contábil do futuro
Alterado sistema de extrato, para quando o mesmo é quitando, cancelado não pode mais ser alterado.
Todos os locais do sistema a palavra "holerite" foi trocado pela palavra extrato
Adicionado na tabela de movimentação linha onde é possível verificar o valor total de movimentações mensal
Adicionado função de mensagem, quando se possui contas vencidas de menses passados.
Adicionado nas movimentações o saldo da conta atual

## ATUALIZAÇÃO 0.2 LANÇAMENTO 01/04/2026

Criação de menu para o cadastro de notas fiscais de entrada e de saída
Desenvolvimento de campo para o usuário cadastrar comprovantes de pagamentos das contas, caso o sistema esteja configurado para receber comprovantes
Desenvolvimento de novos relatórios no dashboard.

## ATUALIZAÇÃO alfa 0.0.1 LANÇAMENTO 03/09/2026
Correção de Bugs