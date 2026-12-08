set names utf8mb4;
drop database if exists insetos;
create database insetos character set utf8mb4 collate utf8mb4_unicode_ci;
use insetos;

create table if not exists usuarios(
    id_usu int primary key auto_increment,
    nome_usu varchar(250) not null,
    email varchar(250) not null unique,
    senha varchar(255) not null, -- guarda o hash gerado por password_hash()
    telefone varchar(20),
    data_nasc date,
    entrou_em timestamp default current_timestamp
);

create table if not exists filiados(
    id_fili int not null primary key,
    nome_filia varchar(250) not null,
    endereco varchar(250) not null,
    telefone varchar(15),
    email varchar(250) unique not null
);

create table if not exists insetos(
    id_inseto int primary key auto_increment,
    nome_inseto varchar(250) not null,
    filiado_id int,
    img varchar(250),
    dominio varchar(20),
    reino varchar(20),
    filo varchar(20),
    classe varchar(20),
    ordem varchar(20),
    familia varchar(20),
    genero varchar(20),
    especie varchar(20),
    descr varchar(1000),
    adicionado_em timestamp default current_timestamp,
    foreign key (filiado_id) references filiados(id_fili)
);

create table if not exists favoritos(
    usu_id int not null,
    ins_id int not null,
    criado_em timestamp default current_timestamp,
    primary key(usu_id, ins_id),
    foreign key (usu_id) references usuarios(id_usu) on delete cascade,
    foreign key (ins_id) references insetos(id_inseto) on delete cascade
);

insert into filiados(id_fili, nome_filia, endereco, telefone, email) values
(31, 'Antônio Devisate', 'Hygino Muzzi, 200', '5514112345567', '031educa@cps.sp.gov.br'),
(32, 'Antônio Magliano', 'Ararinha azul, 12-A', '5511676737423', '032educa@cps.sp.gov.br'),
(25, 'Paulo Ornellas Carvalho de Barros', 'Lírio vermelho, 90', '5511908765432', '025educa@cps.sp.gov.br'),
(12, 'Rodrigues de Abreu', 'Polvo roxo, 8', '5514456781200', '012educa@cps.sp.gov.br');

insert into insetos(nome_inseto, filiado_id, img, genero, descr) values
('Lacraia', 31, 'midia/upload/insetos/1.jpg', 'Scolopendra', 'Tem várias patas, ferrão e é venenoso.'),
('Borboleta azul', 31, 'midia/upload/insetos/2.webp', 'Lepidoptera', 'Tem lindas asas e voa à procura de açúcar.'),
('Aranha armadeira', 31, 'midia/upload/insetos/3.webp', 'Phoneutria', 'É uma aranha. Não faz armadilhas com teias: ela pula em ataque surpresa.'),
('Tanajura', 31, 'midia/upload/insetos/4.jfif', 'Formicidae', 'Uma abelha beeem grande. Quem come diz que tem gosto bom.'),
('Mamangaba', 31, 'midia/upload/insetos/5.jfif', 'Bombus', 'Uma abelha muito, MUITO, M-U-I-T-O grande. É dócil e gosta de Maracujá.'),
('Abelha Jataí', 25, 'midia/upload/insetos/6.jfif', 'Tetragonisca', 'O melhor mel medicinal! São inofensivas e preferem ninhos em garrafas pets.'),
('Joaninha', 25, 'midia/upload/insetos/7.jpg', '', 'Geralmente vermelhas com pintinhas pretas, mas há várias outras cores.'),
('Besouro Fogo', 12, 'midia/upload/insetos/8.jfif', 'Pyrophorus', 'Um besouro que emite luz bioluminescente, igual vaga-lumes terrestres.'),
('Libélula', 31, 'midia/upload/insetos/9.avif', '', 'Um "dragão" da água.');



alter table usuarios add column papel varchar(10) not null default 'usuario';
update usuarios set papel = 'admin' where email = 'superadmin@gmail.com';
create table if not exists banners(
    id_banner int primary key auto_increment,
    posicao int not null unique,
    img varchar(250) not null,
    alt varchar(250),
    atualizado_em timestamp default current_timestamp on update current_timestamp
);
insert ignore into banners(posicao, img, alt) values
(1, 'midia/img/Abelhas-Safra-de-mel.jpg', 'abelha na colmeia'),
(2, 'midia/img/besouro-verde.jpg', 'besouro verde'),
(3, 'midia/img/borboleta.png', 'borboleta monarca na flor');

create table if not exists cards_info(
    id_card int primary key auto_increment,
    posicao int not null unique,
    titulo varchar(100) not null,
    texto varchar(500) not null,
    img varchar(250),
    atualizado_em timestamp default current_timestamp on update current_timestamp
);
insert ignore into cards_info(posicao, titulo, texto, img) values
(1, 'Polinizadores', 'Some quick example text to build on the card title and make up the bulk of the card’s content.', 'midia/img/abelha-flor.jpg'),
(2, 'Exoesqueletos', 'Some quick example text to build on the card title and make up the bulk of the card’s content.', 'midia/img/besouro-japones.jpg'),
(3, 'Migrações', 'Some quick example text to build on the card title and make up the bulk of the card’s content.', 'midia/img/varias-monarcas.jpg');

create table if not exists visitas(
    id_visita int primary key auto_increment,
    usu_id int not null,
    filiado_id int not null,
    data_visita datetime not null,
    pessoas int not null default 1,
    obs varchar(500),
    status varchar(12) not null default 'pendente',
    criado_em timestamp default current_timestamp,
    foreign key (usu_id) references usuarios(id_usu) on delete cascade,
    foreign key (filiado_id) references filiados(id_fili) on delete cascade
);

create table if not exists pedidos_exclusao(
    id_pedido int primary key auto_increment,
    usu_id int not null,
    motivo varchar(500),
    status varchar(10) not null default 'pendente',
    criado_em timestamp default current_timestamp,
    foreign key (usu_id) references usuarios(id_usu) on delete cascade
);