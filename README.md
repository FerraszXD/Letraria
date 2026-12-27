# 📚 Letraria

**Sua história merece ser lida.**

Plataforma web de autopublicação para escritores amadores de todos os gostos: publique suas obras, descubra novos autores, avalie e favorite o que leu.

Trabalho de Graduação do curso de Análise e Desenvolvimento de Sistemas da FATEC Araçatuba.

<!-- Adicione os prints em docs/ e descomente:
![Página inicial](docs/home.png)
![Página de uma obra](docs/obra.png)
-->

## ✨ Funcionalidades

- Cadastro, login e recuperação de senha por e-mail
- Perfil de autor com foto e biografia
- Publicação, edição e exclusão de obras, com capa
- Catálogo com filtro por categoria e página de autores
- Avaliações de 1 a 5 estrelas com comentários
- Lista de favoritos

## 🛠️ Tecnologias

- **Back-end:** PHP com PDO e prepared statements
- **Banco de dados:** MySQL / MariaDB
- **Front-end:** HTML, CSS e JavaScript
- **E-mail:** PHPMailer
- **Ambiente:** XAMPP

## 🚀 Como rodar

1. Clone este repositório dentro da pasta `htdocs` do XAMPP, com o nome `letraria`.
2. Inicie o **Apache** e o **MySQL** no painel do XAMPP.
3. No phpMyAdmin, importe o arquivo `letraria.sql`.
4. Confira os dados de conexão em `config/conexao.php`.
5. Para a recuperação de senha, copie `config/email.example.php` para `config/email.php` e preencha com seu e-mail e uma senha de app do Gmail.
6. Acesse `http://localhost/letraria`.

### Conta de demonstração

| E-mail | Senha |
|---|---|
| `marina.lopes@email.com` | `password` |

Os usuários e textos do banco são fictícios, apenas para demonstração.

## 👥 Autoria

Projeto desenvolvido em dupla:

- **Rafa**: desenvolvimento principal
- **Carlos Eliel da Silva**: coautor do Trabalho de Graduação

**Orientador:** Prof. Me. Saulo Felício Fernandes Zambotti
