<?php

return [
    'users' => [
        'register' => [
            'accept_terms' => 'Eu aceito os <a href=":terms_of_use_path" class="underline">Termos de Uso</a> e a <a href=":privacy_policy_path" class="underline">Política de Privacidade</a>',
            'phone' => 'Telefone',
        ],
        'profile' => [
            'phone' => [
                'title' => 'Telefone',
                'description' => 'Adicione e atualize seu número de telefone',
                'submit' => 'Atualizar',
                'notify' => 'Perfil atualizado com sucesso!',
            ],
            'username' => [
                'title' => 'Nome de Usuário',
                'description' => 'Adicione e atualize seu nome de usuário',
                'submit' => 'Atualizar',
                'notify' => 'Username atualizado com sucesso!',
            ],
        ],
        'navigation' => [
            'user' => 'Usuário|Usuários',
            'role' => 'Função|Funções',
            'group' => 'Usuários',
        ],
    ],

    'features' => [
        'title' => 'Funcionalidades',
        'heading' => 'Funcionalidades',
        'subheading' => 'Habilite ou desabilite funcionalidades do sistema.',
        'auth' => [
            'title' => 'Autenticação',
            'registration' => [
                'label' => 'Registro',
                'help_text' => 'Habilitar pagina de registro.',
            ],
        ],
        'webhooks' => [
            'title' => 'Webhooks',
            'subtitle' => 'Habilitar páginas de webhooks.',
            'active' => [
                'label' => 'Ativo',
            ],
        ],
        'whatsapp_chat' => [
            'title' => 'WhatsApp Chat',
            'subtitle' => 'Habilitar widget de chat do WhatsApp no site.',
            'active' => [
                'label' => 'Ativo',
            ],
            'attendants' => [
                'title' => 'Atendentes',
                'avatar' => [
                    'label' => 'Avatar',
                ],
                'icon' => [
                    'label' => 'Icone',
                ],
                'active' => [
                    'label' => 'Ativo',
                ],
                'name' => [
                    'label' => 'Nome',
                    'help_text' => 'Nome do atendente.',
                ],
                'label' => [
                    'label' => 'Label',
                    'help_text' => 'Descricao do atendente.',
                ],
                'phone' => [
                    'label' => 'Telefone',
                ],
            ],
            'header' => [
                'label' => 'Cabeçalho',
            ],
            'footer' => [
                'label' => 'Rodapé',
            ],
        ],
        'user' => [
            'title' => 'Usuário',
            'subtitle' => 'Habilite ou desabilite funcionalidades do usuário.',
            'switch_language' => [
                'label' => 'Trocar Idioma',
                'help_text' => 'Habilitar opção de troca de idioma na barra superior.',
            ],
            'phone' => [
                'label' => 'Telefone',
                'help_text' => 'Habilitar telefone na página de registro e perfil.',
            ],
            'username' => [
                'label' => 'Username',
                'help_text' => 'Habilitar nome de usuário na página de registro e perfil. Deve ser único.',
            ],
            'registration' => [
                'label' => 'Registro',
                'help_text' => 'Habilitar pagina de registro.',
            ],
        ],
    ],

    'settings' => [
        'title' => 'Configurações',
        'heading' => 'Configurações',
        'subheading' => 'Configure o comportamento do sistema.',
        'seo' => [
            'title' => 'SEO',
            'subtitle' => 'Configure o SEO do sistema.',
            'name' => [
                'label' => 'Nome',
            ],
            'keywords' => [
                'label' => 'Palavras-chave',
                'help_text' => 'Pressione Enter para adicionar palavras-chave.',
            ],
            'description' => [
                'label' => 'Descrição',
                'help_text' => 'HTML não é permitido.',
            ],
        ],
        'sitemap' => [
            'title' => 'Sitemap',
            'subtitle' => 'Configure o sitemap do site.',
            'active' => [
                'label' => 'Ativo',
            ],
            'pages' => [
                'title' => 'Páginas',
                'page' => [
                    'label' => 'Páginas',
                ],
            ],
        ],
        'robots' => [
            'title' => 'Robots',
            'subtitle' => 'Configure o robots do site.',
            'label' => 'Robots',
            'allowed_domains' => [
                'label' => 'Domínios Permitidos',
                'helper_text' => 'Estes domínios podem ser indexados por robôs de busca.',
            ],
        ],
        'style' => [
            'title' => 'Estilo',
            'subtitle' => 'Configure o estilo, marca e cores do sistema.',
            'logo' => [
                'label' => 'Logo',
                'help_text' => 'Envie seu logo. Tamanho recomendado: proporção de 3x1.',
            ],
            'og' => [
                'label' => 'OG',
                'help_text' => 'Configure a imagem Open Graph para compartilhamento nas redes sociais.',
            ],
            'logo_size' => [
                'label' => 'Tamanho do Logo',
                'help_text' => 'Exemplo: 2rem',
            ],
            'favicon' => [
                'label' => 'Favicon',
                'help_text' => 'Envie seu favicon. Tamanho recomendado: 16x16px. Formatos suportados: .ico, .png, .svg.',
            ],
        ],
        'embed' => [
            'title' => 'Embed',
            'subtitle' => 'Configure códigos de incorporação.',
            'head' => [
                'label' => 'Head',
                'help_text' => 'HTML para ser inserido na head do site. Ex: Google Analytics.',
            ],
        ],
        'terms_and_privacy_policy' => [
            'title' => 'Termos e Política de Privacidade',
            'subtitle' => 'Configure os termos e a política de privacidade do sistema.',
            'terms' => [
                'label' => 'Termos',
            ],
            'privacy_policy' => [
                'label' => 'Política de Privacidade',
            ],
        ],
        'security' => [
            'title' => 'Segurança',
            'subtitle' => 'Configure o comportamento de segurança do site.',
            'restrict_ips' => [
                'label' => 'Restringir IPs',
                'help_text' => 'Cuidado: Se você bloquear seu próprio IP, será bloqueado do sistema e terá que remover o IP do banco de dados manualmente ou acessar de outro IP.',
            ],
            'restrict_users' => [
                'label' => 'Restringir Usuários',
                'help_text' => 'Cuidado: Se você bloquear seu próprio usuário, será bloqueado do sistema e terá que remover o usuário do banco de dados manualmente ou acessar com outro usuário.',
            ],
        ],
        'localization' => [
            'title' => 'Localização',
            'subtitle' => 'Configure a localização do sistema.',
            'timezone' => [
                'label' => 'Fuso Horário',
                'help_text' => 'A hora atual é :time.',
            ],
            'locale' => [
                'label' => 'Idioma',
                'help_text' => 'Se você mudar o idioma, ele será exibido de acordo com a configuração.',
            ],
            'locales' => [
                'label' => 'Idiomas',
                'help_text' => 'Lista de idiomas disponíveis.',
            ],
        ],
    ],

    'privacy-policy' => [
        'title' => 'Política de Privacidade',
    ],

    'terms-of-use' => [
        'title' => 'Termos de Serviço',
    ],

    'dashboard' => [
        'account' => [
            'heading' => 'Minha Conta',
            'welcome' => 'Bem-vindo(a)',
            'active_session' => 'Sessão ativa',
            'logout' => 'Sair',
            'avatar_alt' => 'Avatar de :name',
        ],
        'app_info' => [
            'heading' => 'Informações do Sistema',
            'docs' => 'Documentação',
            'support' => 'Suporte',
            'fields' => [
                'name' => 'Nome da Aplicação',
                'version' => 'Versão',
                'description' => 'Descrição Curta',
                'icon' => 'Ícone',
                'docs_label' => 'Texto do Botão de Documentação',
                'docs_url' => 'URL da Documentação',
                'support_label' => 'Texto do Botão de Suporte',
                'support_url' => 'URL do Suporte',
            ],
        ],
        'beta_info' => [
            'heading' => 'Banner de Aviso / Beta',
            'default_title' => 'Ambiente Beta :app',
            'default_description' => 'Estamos evoluindo a plataforma com novas funcionalidades e melhorias contínuas.',
            'active' => 'Ativo',
            'default_link_text' => 'Guia & Novidades',
            'fields' => [
                'title' => 'Título do Banner',
                'version' => 'Tag de Versão',
                'description' => 'Descrição Curta',
                'sub_description' => 'Descrição Detalhada',
                'show_active_badge' => 'Exibir Tag de Status',
                'active_badge_label' => 'Texto da Tag de Status',
                'show_button' => 'Exibir Botão de Ação Externa',
                'link_text' => 'Texto do Botão de Ação',
                'link_url' => 'URL do Botão de Ação',
            ],
        ],
        'heatmap' => [
            'heading' => 'Assiduidade de Acessos',
            'description' => 'Assiduidade de acessos do usuário ao longo do ano conforme os registros de log de acesso.',
            'total_in_year' => '{0} 0 acessos em :year|{1} 1 acesso em :year|[2,*] :count acessos em :year',
            'access_count' => '{0} 0 acessos|{1} 1 acesso|[2,*] :count acessos',
            'no_access_on' => 'Nenhum acesso em :date',
            'access_on' => '{1} 1 acesso em :date|[2,*] :count acessos em :date',
            'clear' => 'limpar',
            'clear_selection' => 'Limpar seleção',
            'less' => 'Menos',
            'more' => 'Mais',
            'fields' => [
                'title' => 'Título do Widget',
                'color_scheme' => 'Esquema de Cores do Mapa',
                'show_user' => 'Exibir Identificação do Usuário no Topo',
                'show_legend' => 'Exibir Legenda de Intensidade no Rodapé',
            ],
            'palettes' => [
                'github' => 'Verde GitHub Clássico (Padrão)',
                'ocean' => 'Azul Oceano',
                'amethyst' => 'Roxo Ametista',
                'amber' => 'Âmbar Solar',
            ],
        ],
        'tabs' => [
            'configure' => 'Configurar Abas',
            'configure_tooltip' => 'Crie novas abas, altere títulos, ícones e organize os widgets',
            'modal_heading' => 'Configuração do Painel de Abas',
            'modal_description' => 'Crie novas abas, altere títulos, ícones, badges e organize quais widgets devem aparecer em cada aba.',
            'save' => 'Salvar Configuração de Abas',
            'saved' => 'Abas do painel configuradas com sucesso!',
            'add_tab' => 'Adicionar Nova Aba',
            'new_tab' => 'Nova Aba',
            'add_widget' => 'Adicionar Widget',
            'reset' => 'Restaurar Abas Padrões',
            'reset_heading' => 'Restaurar Abas Padrões?',
            'reset_description' => 'Todas as abas customizadas serão excluídas e o painel voltará à configuração original.',
            'reset_done' => 'Configuração de abas restaurada para o padrão!',
            'fields' => [
                'tabs' => 'Abas do Painel',
                'id' => 'Identificador (Slug)',
                'label' => 'Título da Aba',
                'icon' => 'Ícone',
                'badge' => 'Etiqueta / Badge (Opcional)',
                'badge_color' => 'Cor da Badge',
                'widgets' => 'Widgets desta Aba',
                'widget' => 'Widget',
                'column_span' => 'Largura',
            ],
        ],
        'widget_config' => [
            'configure' => 'Configurar',
            'configure_tooltip' => 'Configurar este widget',
            'configure_instance' => 'Configurar Instância',
            'configure_instance_tooltip' => 'Configurar esta instância do widget',
            'modal_heading' => 'Configurar: :title',
            'modal_heading_instance' => 'Configurar: :title (:instance)',
            'modal_description' => 'Personalize os parâmetros deste widget.',
            'save' => 'Salvar Configurações',
            'save_instance' => 'Salvar Configurações da Instância',
            'saved' => 'Configurações do widget salvas com sucesso!',
            'saved_instance' => 'Configurações salvas para esta instância!',
        ],
    ],
];
