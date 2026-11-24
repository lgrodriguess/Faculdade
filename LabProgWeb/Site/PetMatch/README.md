# PetMatch

Portal de adoção de animais de estimação feito com HTML, CSS, JavaScript/jQuery, PHP e MySQL.

## Como executar

Com Homebrew (macOS):

```bash
brew install php mysql
brew services start mysql
mysql -u root < banco/script.sql
php -S localhost:8000
```

Depois abra http://localhost:8000/index.php.

Com XAMPP: copie esta pasta para `htdocs`, ligue Apache e MySQL, importe `banco/script.sql` pelo phpMyAdmin e abra http://localhost/PetMatch/index.php.

Se o MySQL tiver senha ou outra porta, ajuste `includes/config.php`.

Área da ONG: `login.php` (usuário `admin`, senha `petmatch123`).

## Estrutura

```
PetMatch/
├── index.php          página inicial (pets, feiras e vacinas vêm do banco)
├── sobre.php          sobre nós
├── cadastro.php       formulário de pré-cadastro
├── processar.php      valida e grava o formulário
├── login.php          entrada da área da ONG
├── admin.php          solicitações de adoção
├── logout.php
├── assets/
│   ├── css/style.css
│   ├── js/            script.js e fotos.js
│   └── img/           fotos dos pets
├── includes/          config, conexão, funções, cabeçalho e rodapé
└── banco/
    ├── script.sql     criação do banco e dados de teste
    └── diagrama-er.*  diagrama entidade-relacionamento (.png, .svg e .dot)
```

## Banco de dados

Oito tabelas: `adotante`, `solicitacao_adocao`, `pet`, `traco`, `pet_traco`, `tipo_moradia`, `feira_adocao` e `vacina`, mais a view `vw_solicitacoes`. O diagrama está em `banco/diagrama-er.png`.

- Cada envio do formulário gera uma solicitação ligada a um adotante e, opcionalmente, a um pet.
- O CPF identifica o adotante: se já existe, os dados são atualizados.
- O mesmo adotante não pede o mesmo pet duas vezes, e um e-mail não serve para dois CPFs.
- Só pets disponíveis aparecem no site; ao aprovar uma solicitação o pet passa a adotado.

## Segurança

Consultas preparadas (PDO), escape de toda saída, token CSRF nos formulários, validação também no servidor, senha com `password_hash` e CPF mascarado na listagem.
