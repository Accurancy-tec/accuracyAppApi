CREATE TABLE public.usuario (
  id_usuario integer GENERATED ALWAYS AS IDENTITY NOT NULL,
  nome_usuario character varying NOT NULL,
  telefone_usuario character varying,
  email_usuario character varying NOT NULL UNIQUE,
  senha_usuario character varying,
  perfil_usuario USER-DEFINED,
  foto_url_usuario character varying,
  email_verificado_usuario boolean NOT NULL DEFAULT false,
  ativo_usuario boolean NOT NULL DEFAULT true,
  criado_em timestamp without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em timestamp without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
  saldo numeric NOT NULL DEFAULT 0.00,
  foto_usuario character varying,
  terms_accepted_at timestamp with time zone,
  terms_version character varying,
  CONSTRAINT usuario_pkey PRIMARY KEY (id_usuario)
);

CREATE TABLE public.token_usuario (
  id_token integer GENERATED ALWAYS AS IDENTITY NOT NULL,
  id_usuario integer NOT NULL,
  tipo_token USER-DEFINED NOT NULL,
  token_hash character varying NOT NULL,
  expira_em timestamp without time zone NOT NULL,
  usado_em timestamp without time zone,
  criado_em timestamp without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT token_usuario_pkey PRIMARY KEY (id_token),
  CONSTRAINT fk_token_usuario FOREIGN KEY (id_usuario) REFERENCES public.usuario(id_usuario)
);

CREATE TABLE public.sessao_usuario (
  id_sessao integer GENERATED ALWAYS AS IDENTITY NOT NULL,
  id_usuario integer NOT NULL,
  refresh_token_hash character varying NOT NULL,
  dispositivo_sessao character varying,
  criado_em timestamp without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expira_em timestamp without time zone NOT NULL,
  revogado_em timestamp without time zone,
  plataforma_sessao character varying,
  ultimo_uso_em timestamp without time zone,
  CONSTRAINT sessao_usuario_pkey PRIMARY KEY (id_sessao),
  CONSTRAINT fk_sessao_usuario FOREIGN KEY (id_usuario) REFERENCES public.usuario(id_usuario)
);

CREATE TABLE public.ativo (
  id_ativo integer GENERATED ALWAYS AS IDENTITY NOT NULL,
  simbolo_ativo character varying NOT NULL UNIQUE,
  nome_ativo character varying NOT NULL,
  categoria_ativo USER-DEFINED NOT NULL,
  cotacao_automatica_ativo boolean NOT NULL DEFAULT true,
  criado_em timestamp without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT ativo_pkey PRIMARY KEY (id_ativo)
);

CREATE TABLE public.cotacao_ativo (
  id_cotacao integer GENERATED ALWAYS AS IDENTITY NOT NULL,
  id_ativo integer NOT NULL,
  data_cotacao date NOT NULL,
  preco_fechamento_cotacao numeric NOT NULL,
  criado_em timestamp without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT cotacao_ativo_pkey PRIMARY KEY (id_cotacao),
  CONSTRAINT fk_cotacao_ativo FOREIGN KEY (id_ativo) REFERENCES public.ativo(id_ativo)
);

CREATE TABLE public.carteira (
  id_carteira integer GENERATED ALWAYS AS IDENTITY NOT NULL,
  id_usuario integer NOT NULL,
  nome_carteira character varying NOT NULL DEFAULT 'Carteira principal'::character varying,
  tipo_carteira USER-DEFINED NOT NULL DEFAULT 'Real'::tipo_carteira_enum,
  saldo_livre_carteira numeric NOT NULL DEFAULT 0.00 CHECK (saldo_livre_carteira >= 0::numeric),
  criado_em timestamp without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
  meta_carteira numeric NOT NULL DEFAULT 0.00,
  estilo_carteira USER-DEFINED NOT NULL DEFAULT 'Renda Variavel'::estilo_carteira_enum,
  capital_simulado_carteira numeric NOT NULL DEFAULT 0 CHECK (capital_simulado_carteira >= 0::numeric),
  meta_atingida_em timestamp without time zone,
  deleted_at timestamp with time zone,
  CONSTRAINT carteira_pkey PRIMARY KEY (id_carteira),
  CONSTRAINT fk_carteira_usuario FOREIGN KEY (id_usuario) REFERENCES public.usuario(id_usuario)
);

CREATE TABLE public.item_investimento (
  id_item_investimento integer GENERATED ALWAYS AS IDENTITY NOT NULL,
  id_carteira integer NOT NULL,
  id_ativo integer NOT NULL,
  quantidade_item numeric NOT NULL DEFAULT 0,
  preco_medio_item numeric NOT NULL DEFAULT 0,
  atualizado_em timestamp without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT item_investimento_pkey PRIMARY KEY (id_item_investimento),
  CONSTRAINT fk_item_carteira FOREIGN KEY (id_carteira) REFERENCES public.carteira(id_carteira),
  CONSTRAINT fk_item_ativo FOREIGN KEY (id_ativo) REFERENCES public.ativo(id_ativo)
);

CREATE TABLE public.aporte (
  id_aporte integer GENERATED ALWAYS AS IDENTITY NOT NULL,
  id_carteira integer NOT NULL,
  id_ativo integer NOT NULL,
  tipo_aporte USER-DEFINED NOT NULL DEFAULT 'Compra'::tipo_aporte_enum,
  quantidade_aporte numeric,
  valor_aporte numeric NOT NULL,
  recorrencia_aporte USER-DEFINED NOT NULL DEFAULT 'Único'::recorrencia_aporte_enum,
  status_aporte USER-DEFINED NOT NULL DEFAULT 'Concluída'::status_aporte_enum,
  observacao_aporte character varying,
  data_aporte date NOT NULL,
  criado_em timestamp without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT aporte_pkey PRIMARY KEY (id_aporte),
  CONSTRAINT fk_aporte_carteira FOREIGN KEY (id_carteira) REFERENCES public.carteira(id_carteira),
  CONSTRAINT fk_aporte_ativo FOREIGN KEY (id_ativo) REFERENCES public.ativo(id_ativo)
);

CREATE TABLE public.aporte_recorrente (
  id_aporte_recorrente integer GENERATED ALWAYS AS IDENTITY NOT NULL,
  id_carteira integer NOT NULL,
  id_ativo integer NOT NULL,
  valor_recorrente numeric NOT NULL,
  frequencia_recorrente USER-DEFINED NOT NULL,
  dia_referencia_recorrente smallint,
  ativo_flag_recorrente boolean NOT NULL DEFAULT true,
  proxima_execucao_recorrente date,
  criado_em timestamp without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT aporte_recorrente_pkey PRIMARY KEY (id_aporte_recorrente),
  CONSTRAINT fk_recorrente_carteira FOREIGN KEY (id_carteira) REFERENCES public.carteira(id_carteira),
  CONSTRAINT fk_recorrente_ativo FOREIGN KEY (id_ativo) REFERENCES public.ativo(id_ativo)
);

CREATE TABLE public.notificacao (
  id_notificacao integer GENERATED ALWAYS AS IDENTITY NOT NULL,
  id_usuario integer NOT NULL,
  titulo_notificacao character varying NOT NULL,
  mensagem_notificacao character varying NOT NULL,
  tipo_notificacao USER-DEFINED NOT NULL DEFAULT 'Sistema'::tipo_notificacao_enum,
  lida_notificacao boolean NOT NULL DEFAULT false,
  criado_em timestamp without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT notificacao_pkey PRIMARY KEY (id_notificacao),
  CONSTRAINT fk_notificacao_usuario FOREIGN KEY (id_usuario) REFERENCES public.usuario(id_usuario)
);

CREATE TABLE public.curso (
  id_curso integer GENERATED ALWAYS AS IDENTITY NOT NULL,
  titulo_curso character varying NOT NULL,
  descricao_curso text,
  categoria_curso USER-DEFINED NOT NULL,
  nivel_curso USER-DEFINED NOT NULL,
  duracao_minutos_curso smallint NOT NULL,
  url_video_curso character varying NOT NULL,
  url_thumb_curso character varying,
  id_administrador integer,
  criado_em timestamp without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT curso_pkey PRIMARY KEY (id_curso),
  CONSTRAINT fk_curso_administrador FOREIGN KEY (id_administrador) REFERENCES public.administrador(id_administrador)
);

CREATE TABLE public.trilha (
  id_trilha integer GENERATED ALWAYS AS IDENTITY NOT NULL,
  titulo_trilha character varying NOT NULL,
  icone_trilha character varying,
  ordem_trilha smallint,
  criado_em timestamp without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
  playlist_youtube_trilha character varying,
  descricao_trilha text,
  total_videos_trilha smallint,
  CONSTRAINT trilha_pkey PRIMARY KEY (id_trilha)
);

CREATE TABLE public.atividade (
  id_atividade integer GENERATED ALWAYS AS IDENTITY NOT NULL,
  id_trilha integer NOT NULL,
  id_curso integer NOT NULL,
  ordem_atividade smallint NOT NULL DEFAULT 1,
  CONSTRAINT atividade_pkey PRIMARY KEY (id_atividade),
  CONSTRAINT fk_atividade_trilha FOREIGN KEY (id_trilha) REFERENCES public.trilha(id_trilha),
  CONSTRAINT fk_atividade_curso FOREIGN KEY (id_curso) REFERENCES public.curso(id_curso)
);

CREATE TABLE public.item_progresso (
  id_item_progresso integer GENERATED ALWAYS AS IDENTITY NOT NULL,
  id_usuario integer NOT NULL,
  id_atividade integer NOT NULL,
  percentual_progresso smallint NOT NULL DEFAULT 0,
  concluido_progresso boolean NOT NULL DEFAULT false,
  ultima_posicao_segundos integer,
  atualizado_em timestamp without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT item_progresso_pkey PRIMARY KEY (id_item_progresso),
  CONSTRAINT fk_progresso_usuario FOREIGN KEY (id_usuario) REFERENCES public.usuario(id_usuario),
  CONSTRAINT fk_progresso_atividade FOREIGN KEY (id_atividade) REFERENCES public.atividade(id_atividade)
);

CREATE TABLE public.administrador (
  id_administrador integer GENERATED ALWAYS AS IDENTITY NOT NULL,
  nome_administrador character varying NOT NULL,
  email_administrador character varying NOT NULL UNIQUE,
  senha_administrador character varying NOT NULL,
  nivel_acesso_administrador USER-DEFINED NOT NULL DEFAULT 'Editor'::nivel_acesso_administrador_enum,
  criado_em timestamp without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT administrador_pkey PRIMARY KEY (id_administrador)
);

CREATE TABLE public.titulos_renda_fixa (
  id_titulo integer NOT NULL DEFAULT nextval('titulos_renda_fixa_id_titulo_seq'::regclass),
  nome_titulo character varying NOT NULL,
  tipo_titulo character varying NOT NULL,
  rentabilidade numeric NOT NULL CHECK (rentabilidade >= 0::numeric),
  indexador character varying NOT NULL DEFAULT 'CDI'::character varying,
  aplicacao_minima numeric NOT NULL CHECK (aplicacao_minima > 0::numeric),
  vencimento date NOT NULL,
  liquidez character varying NOT NULL,
  taxa_administracao numeric NOT NULL DEFAULT 0 CHECK (taxa_administracao >= 0::numeric),
  possui_garantia_fgc boolean NOT NULL DEFAULT false,
  descricao text,
  ativo boolean NOT NULL DEFAULT true,
  data_cadastro timestamp without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT titulos_renda_fixa_pkey PRIMARY KEY (id_titulo)
);

CREATE TABLE public.transacao_saldo (
  id_transacao bigint GENERATED ALWAYS AS IDENTITY NOT NULL,
  id_usuario bigint NOT NULL,
  tipo_transacao character varying NOT NULL CHECK (tipo_transacao::text = ANY (ARRAY['Deposito'::character varying, 'Compra'::character varying, 'Venda'::character varying]::text[])),
  valor numeric NOT NULL CHECK (valor > 0::numeric),
  descricao text,
  data_transacao timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
  id_carteira integer,
  CONSTRAINT transacao_saldo_pkey PRIMARY KEY (id_transacao),
  CONSTRAINT fk_transacao_saldo_carteira FOREIGN KEY (id_carteira) REFERENCES public.carteira(id_carteira),
  CONSTRAINT transacao_saldo_id_usuario_fkey FOREIGN KEY (id_usuario) REFERENCES public.usuario(id_usuario)
);

CREATE TABLE public.oauth (
  id_oauth integer NOT NULL DEFAULT nextval('oauth_id_oauth_seq'::regclass),
  id_usuario integer NOT NULL,
  provedor_oauth USER-DEFINED NOT NULL,
  id_externo_oauth character varying NOT NULL,
  email_oauth character varying,
  criado_em timestamp without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT oauth_pkey PRIMARY KEY (id_oauth),
  CONSTRAINT oauth_id_usuario_fkey FOREIGN KEY (id_usuario) REFERENCES public.usuario(id_usuario)
);

CREATE TABLE public.token_alteracao_usuario (
  id_token integer NOT NULL DEFAULT nextval('token_alteracao_usuario_id_token_seq'::regclass),
  id_usuario integer NOT NULL,
  tipo_token character varying NOT NULL CHECK (tipo_token::text = ANY (ARRAY['troca_senha'::character varying, 'troca_email'::character varying, 'troca_email_novo'::character varying, 'troca_email_autorizacao'::character varying, 'recuperar_senha'::character varying]::text[])),
  novo_email character varying,
  token_hash character varying NOT NULL,
  tentativas integer NOT NULL DEFAULT 0,
  expira_em timestamp without time zone NOT NULL,
  usado_em timestamp without time zone,
  criado_em timestamp without time zone NOT NULL DEFAULT now(),
  CONSTRAINT token_alteracao_usuario_pkey PRIMARY KEY (id_token)
);

CREATE TABLE public.pergunta_usuario (
  id_pergunta integer GENERATED ALWAYS AS IDENTITY NOT NULL,
  id_usuario integer NOT NULL,
  assunto character varying NOT NULL,
  mensagem_pergunta text NOT NULL,
  resposta_pergunta text,
  id_administrador integer,
  respondida_em timestamp without time zone,
  criado_em timestamp without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT pergunta_usuario_pkey PRIMARY KEY (id_pergunta),
  CONSTRAINT pergunta_usuario_id_administrador_fkey FOREIGN KEY (id_administrador) REFERENCES public.administrador(id_administrador),
  CONSTRAINT pergunta_usuario_id_usuario_fkey FOREIGN KEY (id_usuario) REFERENCES public.usuario(id_usuario)
);

CREATE TABLE public.fixed_income_contribution_details (
  contribution_id integer NOT NULL,
  fixed_income_title_id integer NOT NULL,
  contracted_rate numeric NOT NULL CHECK (contracted_rate >= 0::numeric),
  rate_index text NOT NULL CHECK (btrim(rate_index) <> ''::text),
  maturity_date date NOT NULL,
  liquidity_terms text NOT NULL CHECK (btrim(liquidity_terms) <> ''::text),
  created_at timestamp without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fixed_income_contribution_details_pkey PRIMARY KEY (contribution_id),
  CONSTRAINT fixed_income_contribution_details_contribution_id_fkey FOREIGN KEY (contribution_id) REFERENCES public.aporte(id_aporte),
  CONSTRAINT fixed_income_contribution_details_fixed_income_title_id_fkey FOREIGN KEY (fixed_income_title_id) REFERENCES public.titulos_renda_fixa(id_titulo)
);

CREATE TABLE public.variable_income_contribution_details (
  contribution_id integer NOT NULL,
  quantity numeric,
  unit_price numeric,
  created_at timestamp without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT variable_income_contribution_details_pkey PRIMARY KEY (contribution_id),
  CONSTRAINT variable_income_contribution_details_contribution_id_fkey FOREIGN KEY (contribution_id) REFERENCES public.aporte(id_aporte)
);

CREATE TABLE public.ativo_favorito (
  id_favorito integer GENERATED ALWAYS AS IDENTITY NOT NULL,
  id_usuario integer NOT NULL,
  simbolo_ativo character varying NOT NULL CHECK (btrim(simbolo_ativo::text) <> ''::text),
  nome_ativo character varying NOT NULL,
  categoria_ativo character varying NOT NULL CHECK (btrim(categoria_ativo::text) <> ''::text),
  criado_em timestamp without time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT ativo_favorito_pkey PRIMARY KEY (id_favorito),
  CONSTRAINT ativo_favorito_id_usuario_fkey FOREIGN KEY (id_usuario) REFERENCES public.usuario(id_usuario)
);

CREATE TABLE public.quiz_question (
  question_id integer GENERATED ALWAYS AS IDENTITY NOT NULL,
  trail_id integer NOT NULL,
  question text NOT NULL CHECK (char_length(question) >= 5 AND char_length(question) <= 500),
  options jsonb NOT NULL CHECK (jsonb_typeof(options) = 'array'::text AND jsonb_array_length(options) >= 2 AND jsonb_array_length(options) <= 5),
  correct_option smallint NOT NULL,
  explanation text,
  created_by integer,
  created_at timestamp with time zone NOT NULL DEFAULT now(),
  CONSTRAINT quiz_question_pkey PRIMARY KEY (question_id),
  CONSTRAINT quiz_question_trail_id_fkey FOREIGN KEY (trail_id) REFERENCES public.trilha(id_trilha),
  CONSTRAINT quiz_question_created_by_fkey FOREIGN KEY (created_by) REFERENCES public.administrador(id_administrador)
);

CREATE TABLE public.quiz_answer (
  user_id integer NOT NULL,
  question_id integer NOT NULL,
  chosen_option smallint NOT NULL,
  is_correct boolean NOT NULL,
  answered_at timestamp with time zone NOT NULL DEFAULT now(),
  CONSTRAINT quiz_answer_pkey PRIMARY KEY (user_id, question_id),
  CONSTRAINT quiz_answer_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.usuario(id_usuario),
  CONSTRAINT quiz_answer_question_id_fkey FOREIGN KEY (question_id) REFERENCES public.quiz_question(question_id)
);

CREATE TABLE public.roulette_spin (
  id bigint GENERATED ALWAYS AS IDENTITY NOT NULL,
  user_id integer NOT NULL,
  bet_type character varying NOT NULL CHECK (bet_type::text = ANY (ARRAY['vermelho'::character varying, 'preto'::character varying, 'par'::character varying, 'impar'::character varying, 'baixo'::character varying, 'alto'::character varying, 'numero'::character varying]::text[])),
  bet_number smallint CHECK (bet_number >= 0 AND bet_number <= 36),
  amount numeric NOT NULL CHECK (amount >= 1::numeric),
  result_number smallint NOT NULL CHECK (result_number >= 0 AND result_number <= 36),
  payout numeric NOT NULL CHECK (payout >= 0::numeric),
  created_at timestamp with time zone NOT NULL DEFAULT now(),
  CONSTRAINT roulette_spin_pkey PRIMARY KEY (id),
  CONSTRAINT roulette_spin_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.usuario(id_usuario)
);