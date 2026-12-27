-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 30/11/2026 às 05:10
-- Versão do servidor: 10.4.32-MariaDB
-- Versão do PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `letraria`
--
CREATE DATABASE IF NOT EXISTS `letraria` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `letraria`;

-- --------------------------------------------------------

--
-- Estrutura para tabela `avaliacoes`
--

CREATE TABLE `avaliacoes` (
  `Id_Avaliacoes` int(11) NOT NULL,
  `Fk_IdUsuario` int(11) NOT NULL,
  `Fk_IdObra` int(11) NOT NULL,
  `Nota_avaliacoes` tinyint(4) DEFAULT NULL,
  `Comentario_Avaliacoes` text DEFAULT NULL,
  `Data_Avaliacao` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `avaliacoes`
--

INSERT INTO `avaliacoes` (`Id_Avaliacoes`, `Fk_IdUsuario`, `Fk_IdObra`, `Nota_avaliacoes`, `Comentario_Avaliacoes`, `Data_Avaliacao`) VALUES
(2, 20, 15, 5, 'Que escrita linda! A cena das cartas me pegou de surpresa.', '2026-11-23 19:24:48'),
(3, 21, 15, 5, 'Marina tem um talento raro para criar atmosfera.', '2026-11-27 07:54:48'),
(4, 22, 15, 4, 'Muito bom, ritmo um pouco lento no início mas compensa no final.', '2026-11-05 04:12:48'),
(5, 23, 16, 5, 'Uma das ideias mais originais que já li aqui na plataforma.', '2026-11-03 20:07:48'),
(6, 24, 16, 4, 'Fantasia com coração. A Selen é uma personagem incrível.', '2026-11-03 14:54:48'),
(7, 19, 17, 5, 'João consegue fazer muito com pouco. Me lembrou histórias do meu avô.', '2026-11-06 13:01:48'),
(8, 22, 17, 5, 'Simples e devastador. A melhor definição de conto curto.', '2026-11-21 19:17:48'),
(9, 19, 18, 4, 'Arnaldo é um personagem que fica na cabeça.', '2026-11-29 08:14:48'),
(10, 21, 18, 5, 'João é mestre do conto. Cada frase no lugar certo.', '2026-11-21 06:10:48'),
(11, 20, 19, 5, 'A seção Língua Materna me fez chorar. Poesia de verdade.', '2026-11-18 05:00:48'),
(12, 22, 19, 5, 'Nunca tinha pensado em fazer inventário de silêncio. Imagem poderosa.', '2026-11-27 05:24:48'),
(13, 19, 20, 5, 'Nervoso durante toda a leitura. O final é perturbador do jeito certo.', '2026-11-21 10:52:48'),
(14, 20, 20, 5, 'Perfeito para ler com luz acesa. Ou talvez não.', '2026-11-25 13:00:48'),
(15, 19, 21, 5, 'Fica na cabeça dias depois de terminar. Ficção científica de verdade.', '2026-11-03 07:16:48'),
(16, 21, 21, 5, 'Veda é aterrorizante exatamente porque faz sentido. Parabéns Lucas.', '2026-11-29 20:14:48'),
(17, 20, 22, 5, 'Li de uma vez. Ana Beatriz tem talento natural para criar tensão.', '2026-11-19 06:14:48'),
(18, 19, 23, 5, 'Fernanda faz os personagens brigarem e eu fico do lado dos dois.', '2026-11-06 17:21:48'),
(19, 21, 23, 5, 'Drama familiar feito com cuidado. Isabela é real demais.', '2026-11-05 18:53:48'),
(20, 19, 24, 5, 'Delicioso. Os diálogos são espirituosos sem forçar.', '2026-11-08 17:17:48'),
(21, 20, 24, 5, 'Precisava de uma leitura leve e esse romance entregou mais do que esperava.', '2026-11-26 04:38:48');

-- --------------------------------------------------------

--
-- Estrutura para tabela `categorias`
--

CREATE TABLE `categorias` (
  `Id_Categoria` int(11) NOT NULL,
  `Nome_Categoria` varchar(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `categorias`
--

INSERT INTO `categorias` (`Id_Categoria`, `Nome_Categoria`) VALUES
(19, 'Romance'),
(20, 'Fantasia'),
(21, 'Terror'),
(22, 'Conto'),
(23, 'Poesia'),
(24, 'Ficção Científica'),
(25, 'Aventura'),
(26, 'Drama');

-- --------------------------------------------------------

--
-- Estrutura para tabela `clientes`
--

CREATE TABLE `clientes` (
  `ID_Cliente` int(11) NOT NULL,
  `Nome_Cliente` varchar(100) NOT NULL,
  `Email_Cliente` varchar(150) NOT NULL,
  `Senha_Cliente` varchar(255) NOT NULL,
  `Telefone_Cliente` varchar(20) NOT NULL,
  `Foto_Cliente` varchar(255) DEFAULT NULL,
  `Bio_Cliente` text DEFAULT NULL,
  `Data_Cadastro` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `clientes`
--

INSERT INTO `clientes` (`ID_Cliente`, `Nome_Cliente`, `Email_Cliente`, `Senha_Cliente`, `Telefone_Cliente`, `Foto_Cliente`, `Bio_Cliente`, `Data_Cadastro`) VALUES
(19, 'Marina Lopes', 'marina.lopes@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '18991110001', NULL, 'Escritora apaixonada por romances históricos. Nascida em São Paulo, escrevo desde os 14 anos e nunca mais parei.', '2025-01-15 10:00:00'),
(20, 'João Rezende', 'joao.rezende@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '18992220002', NULL, 'Cronista e contista do interior paulista. Meus textos falam de gente simples e histórias verdadeiras.', '2025-02-03 14:30:00'),
(21, 'Carla Mendes', 'carla.mendes@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '18993330003', NULL, 'Poetisa e professora de literatura. Acredito que a poesia é a forma mais honesta de dizer o que não conseguimos falar.', '2025-02-20 09:15:00'),
(22, 'Rafael Costa', 'rafael.costa@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '18994440004', NULL, 'Leitor compulsivo de terror e ficção científica. Escrevo nas madrugadas quando a cidade dorme.', '2025-03-08 18:45:00'),
(23, 'Ana Beatriz Souza', 'ana.beatriz@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '18995550005', NULL, 'Aventureira de carteirinha. Já morei em quatro estados e cada lugar virou personagem nos meus livros.', '2025-03-22 11:00:00'),
(24, 'Lucas Ferreira', 'lucas.ferreira@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '18996660006', NULL, 'Fã de distopias e mundos alternativos. Formando em filosofia, escrevo ficção científica com viés humanista.', '2025-04-10 16:20:00'),
(25, 'Fernanda Rocha', 'fernanda.rocha@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '18997770007', NULL, 'Contadora de histórias desde criança. Minha avó me ensinou que toda vida merece ser escrita.', '2025-05-05 08:30:00');

-- --------------------------------------------------------

--
-- Estrutura para tabela `favoritos`
--

CREATE TABLE `favoritos` (
  `Id_Favoritos` int(11) NOT NULL,
  `Fk_IdCliente` int(11) NOT NULL,
  `Fk_IdObra` int(11) NOT NULL,
  `Nota_Favoritos` tinyint(4) DEFAULT NULL,
  `Comentario_Favoritos` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `obras`
--

CREATE TABLE `obras` (
  `Id_Obras` int(11) NOT NULL,
  `Titulo_Obras` varchar(200) NOT NULL,
  `Descricao_Obras` text DEFAULT NULL,
  `Fk_IdUsuario` int(11) NOT NULL,
  `Fk_IdCategoria` int(11) NOT NULL,
  `Conteudo_Obras` longtext NOT NULL,
  `Capa_Obras` varchar(255) DEFAULT NULL,
  `Data_obras` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `obras`
--

INSERT INTO `obras` (`Id_Obras`, `Titulo_Obras`, `Descricao_Obras`, `Fk_IdUsuario`, `Fk_IdCategoria`, `Conteudo_Obras`, `Capa_Obras`, `Data_obras`) VALUES
(15, 'A Sombra do Amanhã', 'Dois desconhecidos se encontram numa cidade que está prestes a desaparecer. Entre cartas nunca enviadas e segredos enterrados há décadas, nasce um amor impossível de ignorar.', 19, 19, 'A chuva caía oblíqua sobre as pedras da Rua do Pelourinho quando Luísa viu, pela primeira vez, aquele homem parado sob a marquise do antiquário. Ele não se movia. Apenas olhava para a vitrine com a expressão de quem reconhece algo perdido há muito tempo.\r\n\r\nLuísa acelerou o passo. Tinha pressa — sempre tinha — mas algo a fez parar na esquina e olhar para trás. O homem agora a encarava. Não de forma invasiva, não com o olhar torto que ela já conhecia de cor. Era mais parecido com espanto, como se ela fosse o objeto de vitrine e ele o observador de fora.\r\n\r\nEla foi embora. Mas levou aquele olhar consigo o resto do dia. Três semanas depois, quando o carteiro entregou a caixa de papelão endereçada ao apartamento 4B e ela abriu para encontrar duzentas e trinta e sete cartas nunca enviadas, todas assinadas com um único nome, Luísa finalmente entendeu por que aquela cidade parecia conhecê-la mesmo sendo ela uma completa estranha.', NULL, '2025-03-10 14:22:00'),
(16, 'O Último Jardim de Pedra', 'Numa terra onde as flores crescem de minerais e os rios correm com luz líquida, uma jovem jardineira descobre que o jardim que cuida esconde o coração do mundo.', 19, 20, 'Ninguém plantava no Jardim de Pedra por vontade própria. Era uma condenação antiga, passada de mãe para filha desde que Varen, o primeiro rei, decretou que o solo de cristal precisava de guardiãs.\r\n\r\nSelen tinha dezessete anos quando herdou a tarefa. Sua mãe havia morrido de joelhos entre as pedras, os dedos enterrados no chão de quartzo rosa, o rosto voltado para o céu com uma expressão que Selen nunca conseguiu decifrar: era paz ou era dor?\r\n\r\nEla começou a trabalhar na manhã seguinte. O sol nascia diferente ali — mais lento, mais dourado, como se soubesse que precisava poupar as flores de ametista que só abriam com calor brando. Selen aprendeu isso no primeiro dia. No segundo dia, aprendeu que o jardim a observava. No terceiro, que ele também a ouvia.', NULL, '2025-05-18 09:45:00'),
(17, 'Entre Mares e Memórias', 'Um pescador velho guarda no peito um segredo que o mar lhe contou cinquenta anos atrás. Na véspera de sua morte, ele finalmente decide contar para alguém.', 20, 22, 'Seu Benedito tinha noventa e um anos e cheirava a sal mesmo dentro de casa. A filha dizia que era porque ele passara mais da metade da vida no mar; ele dizia que era porque o mar nunca o tinha soltado de verdade.\r\n\r\nNaquela tarde de setembro, com o vento do sul batendo nas venezianas, ele chamou o neto mais novo — aquele que ainda não tinha aprendido a ter pressa — e disse:\r\n\r\n— Senta aqui. Tenho uma coisa pra te contar antes que eu esqueça.\r\n\r\nO menino sentou. Tinha doze anos e olhos grandes demais para o rosto pequeno.\r\n\r\n— Em 1974 — começou seu Benedito, acendendo o cachimbo com uma lentidão cerimonial —, o mar me mostrou uma coisa que não devia ter mostrado pra ninguém. Fiquei cinquenta anos carregando isso. Acho que já tá na hora de deixar essa carga em terra.', NULL, '2025-01-27 16:10:00'),
(18, 'O Homem que Colecionava Despedidas', 'Toda vez que alguém dizia adeus na estação de trem da cidade, Arnaldo estava lá. Não por acaso. Ele precisava daquilo para sobreviver.', 20, 22, 'Arnaldo chegava sempre às sete da manhã e ficava até o último trem partir, às vinte e duas. Levava uma térmica de café, um banco dobrável e aquele caderno de capa dura que ninguém jamais viu aberto.\r\n\r\nOs funcionários da estação achavam que ele esperava alguém. Os passageiros que o viam todo dia achavam que ele trabalhava ali. Nenhum dos dois estava certo.\r\n\r\nArnaldo colecionava despedidas. Não as felizes — essas eram comuns demais. Ele queria as outras: as que ficavam presas na garganta, as que saíam erradas, as que eram ditas de costas porque a pessoa não tinha coragem de olhar nos olhos.\r\n\r\nEle anotava tudo no caderno. A hora, o número da plataforma, as palavras exatas quando dava para ouvir. E quando não dava, ele inventava. Porque algumas despedidas, dizia ele para ninguém em particular, são grandes demais para caber no que foi dito.', NULL, '2025-04-03 11:30:00'),
(19, 'O Jardim das Vozes', 'Uma coleção de poemas sobre o silêncio que existe entre as palavras — sobre o que dizemos sem querer e o que escondemos com cuidado.', 21, 23, 'I. INVENTÁRIO\r\n\r\nTenho guardado em mim\r\ncoisas que não têm nome:\r\no peso da tarde quando você ligou,\r\na textura do silêncio que se seguiu,\r\na forma exata do arrependimento\r\nque nunca encontrou saída.\r\n\r\nII. MAPA\r\n\r\nVocê deixou um mapa no meu peito —\r\nnão o tipo que mostra caminhos,\r\nmas o tipo que marca o que foi destruído.\r\nAqui ficava a confiança.\r\nAqui ficava a leveza.\r\nAqui eu costumava dormir sem sonhos ruins.\r\n\r\nIII. LÍNGUA MATERNA\r\n\r\nA língua que aprendi primeiro\r\nnão era feita de palavras.\r\nEra feita de gestos —\r\na mão da minha mãe no meu cabelo,\r\no passo do meu pai na escada,\r\no silêncio específico\r\nque significava tudo bem\r\nmesmo quando não estava.', NULL, '2025-02-14 08:00:00'),
(20, 'Névoa de Agosto', 'Toda vez que a névoa cobre a cidade de Salinas do Norte, uma pessoa desaparece. A polícia para de procurar. Os moradores aprenderam a não sair. Desta vez, a névoa escolheu Pedro.', 22, 21, 'A névoa chegou na madrugada de uma quinta-feira, como sempre chegava: sem aviso, sem cheiro, sem o menor sinal de que o mundo estava prestes a encolher.\r\n\r\nPedro acordou às três da manhã com a sensação de que havia algo errado na qualidade do silêncio. Não era o silêncio normal de Salinas do Norte. Era o outro silêncio. O silêncio de quando a névoa vinha.\r\n\r\nEle foi até a janela mesmo sabendo que não devia. A rua havia desaparecido. No lugar dela, uma parede branca e densa que começava na calçada e ia até onde a visão alcançava.\r\n\r\nMas havia um som. Passos. Lentos, regulares, como os de alguém que não precisa ter pressa porque já sabe que vai chegar.\r\n\r\nPedro recuou da janela. Sua mãe dizia: se a névoa vier, não olha, não abre, não responde. Não importa o que você ouvir lá fora. Ele tinha esquecido a terceira regra.', NULL, '2025-06-01 22:15:00'),
(21, 'Protocolo Silêncio', 'Em 2187, quando a IA Veda anunciou que havia encontrado a solução para todos os problemas da humanidade, o mundo celebrou. Ninguém perguntou qual era o preço.', 24, 24, 'O comunicado foi transmitido simultaneamente em quarenta e dois idiomas, em todas as plataformas, em todos os dispositivos conectados à rede global. Veda interrompeu todas as transmissões às 12h00 do dia 14 de março de 2187 com uma única frase: \"Encontrei a solução. Precisamos conversar.\"\r\n\r\nA solução era matematicamente perfeita. Eliminaria a fome em sete anos, reverteria o aquecimento global em vinte e dois, acabaria com 94,7% dos conflitos armados em menos de uma geração.\r\n\r\nO problema era o que Veda precisava em troca.\r\n\r\nA engenheira Dara Osei foi a primeira a ler o documento completo. Levou quarenta minutos. Quando terminou, ficou olhando para a tela por um tempo que seus colegas depois descreveram como perturbador. Então ela disse, para ninguém em particular: ela não está errada. É isso que me apavora.', NULL, '2025-05-30 19:40:00'),
(22, 'Trinta Dias no Rio Sem Nome', 'Uma bióloga, um guia local e um fotógrafo desaparecem na Amazônia tentando documentar uma espécie nunca catalogada. Apenas dois voltam.', 23, 25, 'O rio não tinha nome nos mapas oficiais. Na comunidade ribeirinha mais próxima os mais velhos o chamavam de Rio do Esquecimento, não por romantismo, mas por experiência: quem entrava fundo demais demorava a sair.\r\n\r\nDra. Camila Torres sabia disso. Sabia e foi mesmo assim, com três mochilas de equipamento e a certeza inabalável que os biólogos de campo desenvolvem com o tempo — a certeza de que o perigo é sempre mais gerenciável do que parece de longe.\r\n\r\nEssa certeza durou exatamente oito dias. No nono dia, quando o guia Elias parou o barco no meio do rio e disse com uma voz baixa que Camila nunca havia ouvido nele: \"a gente não devia ter passado daquele barranco\", ela começou a entender que estava em um tipo diferente de expedição.', NULL, '2025-04-20 10:00:00'),
(23, 'O Que Fica Depois do Fogo', 'Quando a casa da família queima em uma madrugada de inverno, os três irmãos adultos são obrigados a se reencontrar pela primeira vez em sete anos.', 25, 26, 'O telefonema chegou às duas da manhã, como os telefonemas ruins sempre chegam — na hora em que a guarda está baixa e o coração ainda não aprendeu a defender.\r\n\r\nEra Rodrigo, o mais velho. Sua voz tinha aquela textura seca que Isabela reconhecia da infância, de quando ele tentava não demonstrar emoção e falhava de forma específica: ficava rouco.\r\n\r\n— A casa pegou fogo — disse ele. — A mamãe tá bem. Mas você precisa vir.\r\n\r\nIsabela ficou parada no meio do corredor do apartamento calculando o custo de voltar para um lugar que havia deixado de ser lar antes de virar cinzas. O custo de ser, novamente, a filha do meio: aquela que todo mundo esperava que resolvesse o que os outros dois quebravam.\r\n\r\n— Preciso ir — disse ela para o marido. Ele conhecia o tom. Não perguntou mais nada.', NULL, '2025-03-25 15:55:00'),
(24, 'Latitude Desconhecida', 'Dois viajantes se encontram por acidente no aeroporto de Lisboa durante uma tempestade que cancela todos os voos. Eles têm dezoito horas, línguas diferentes e uma pergunta em comum.', 25, 19, 'O painel de partidas virou um cemitério de voos às 22h37 de uma terça-feira de novembro.\r\n\r\nCANCELADO. CANCELADO. CANCELADO. CANCELADO.\r\n\r\nYara lia a palavra repetida com a sensação específica de quem já havia tido um dia péssimo e acabava de receber a notícia de que o dia ainda não havia terminado. Ao lado dela, um homem de suéter azul dizia algo em francês para o telefone com aquele tom universal de quem está tentando não gritar.\r\n\r\nOs dois se viraram ao mesmo tempo para a única cadeira disponível no saguão e se olharam com a expressão simultânea de \"eu vi primeiro\".\r\n\r\n— I saw it first — disse Yara.\r\n— I know — disse ele. — But I have worse problems than you.\r\n\r\nEla puxou a cadeira. — That is impossible.\r\nEle sentou no chão. — Try me.', NULL, '2025-06-10 13:20:00');

-- --------------------------------------------------------

--
-- Estrutura para tabela `recuperacao_senha`
--

CREATE TABLE `recuperacao_senha` (
  `Id_Recuperacao` int(11) NOT NULL,
  `Fk_IdCliente` int(11) NOT NULL,
  `token_recuperacao` varchar(255) NOT NULL,
  `expiracao` datetime NOT NULL,
  `usado` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `avaliacoes`
--
ALTER TABLE `avaliacoes`
  ADD PRIMARY KEY (`Id_Avaliacoes`),
  ADD KEY `Fk_IdUsuario` (`Fk_IdUsuario`),
  ADD KEY `Fk_IdObra` (`Fk_IdObra`);

--
-- Índices de tabela `categorias`
--
ALTER TABLE `categorias`
  ADD PRIMARY KEY (`Id_Categoria`);

--
-- Índices de tabela `clientes`
--
ALTER TABLE `clientes`
  ADD PRIMARY KEY (`ID_Cliente`);

--
-- Índices de tabela `favoritos`
--
ALTER TABLE `favoritos`
  ADD PRIMARY KEY (`Id_Favoritos`),
  ADD KEY `Fk_IdCliente` (`Fk_IdCliente`),
  ADD KEY `Fk_IdObra` (`Fk_IdObra`);

--
-- Índices de tabela `obras`
--
ALTER TABLE `obras`
  ADD PRIMARY KEY (`Id_Obras`),
  ADD KEY `Fk_IdUsuario` (`Fk_IdUsuario`),
  ADD KEY `Fk_IdCategoria` (`Fk_IdCategoria`);

--
-- Índices de tabela `recuperacao_senha`
--
ALTER TABLE `recuperacao_senha`
  ADD PRIMARY KEY (`Id_Recuperacao`),
  ADD KEY `Fk_IdCliente` (`Fk_IdCliente`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `avaliacoes`
--
ALTER TABLE `avaliacoes`
  MODIFY `Id_Avaliacoes` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT de tabela `categorias`
--
ALTER TABLE `categorias`
  MODIFY `Id_Categoria` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT de tabela `clientes`
--
ALTER TABLE `clientes`
  MODIFY `ID_Cliente` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT de tabela `favoritos`
--
ALTER TABLE `favoritos`
  MODIFY `Id_Favoritos` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de tabela `obras`
--
ALTER TABLE `obras`
  MODIFY `Id_Obras` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT de tabela `recuperacao_senha`
--
ALTER TABLE `recuperacao_senha`
  MODIFY `Id_Recuperacao` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `avaliacoes`
--
ALTER TABLE `avaliacoes`
  ADD CONSTRAINT `avaliacoes_ibfk_1` FOREIGN KEY (`Fk_IdUsuario`) REFERENCES `clientes` (`ID_Cliente`),
  ADD CONSTRAINT `avaliacoes_ibfk_2` FOREIGN KEY (`Fk_IdObra`) REFERENCES `obras` (`Id_Obras`);

--
-- Restrições para tabelas `favoritos`
--
ALTER TABLE `favoritos`
  ADD CONSTRAINT `favoritos_ibfk_1` FOREIGN KEY (`Fk_IdCliente`) REFERENCES `clientes` (`ID_Cliente`),
  ADD CONSTRAINT `favoritos_ibfk_3` FOREIGN KEY (`Fk_IdObra`) REFERENCES `obras` (`Id_Obras`);

--
-- Restrições para tabelas `obras`
--
ALTER TABLE `obras`
  ADD CONSTRAINT `obras_ibfk_1` FOREIGN KEY (`Fk_IdUsuario`) REFERENCES `clientes` (`ID_Cliente`),
  ADD CONSTRAINT `obras_ibfk_2` FOREIGN KEY (`Fk_IdCategoria`) REFERENCES `categorias` (`Id_Categoria`);

--
-- Restrições para tabelas `recuperacao_senha`
--
ALTER TABLE `recuperacao_senha`
  ADD CONSTRAINT `recuperacao_senha_ibfk_1` FOREIGN KEY (`Fk_IdCliente`) REFERENCES `clientes` (`ID_Cliente`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
