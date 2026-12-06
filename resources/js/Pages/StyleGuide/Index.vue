<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import Alert from '../../Components/Feedback/Alert.vue';
import Avatar from '../../Components/UI/Avatar.vue';
import Badge from '../../Components/UI/Badge.vue';
import Breadcrumbs from '../../Components/Navigation/Breadcrumbs.vue';
import Button from '../../Components/UI/Button.vue';
import Calendar from '../../Components/Forms/Calendar.vue';
import Card from '../../Components/UI/Card.vue';
import CheckboxInput from '../../Components/Forms/CheckboxInput.vue';
import Chip from '../../Components/UI/Chip.vue';
import ColorSwatch from '../../Components/StyleGuide/ColorSwatch.vue';
import CurrencyInput from '../../Components/Forms/CurrencyInput.vue';
import DataTable from '../../Components/Data/DataTable.vue';
import DatePicker from '../../Components/Forms/DatePicker.vue';
import DateRangePicker from '../../Components/Forms/DateRangePicker.vue';
import DisplayDate from '../../Components/UI/DisplayDate.vue';
import Demo from '../../Components/StyleGuide/Demo.vue';
import Drawer from '../../Components/Overlays/Drawer.vue';
import DropdownMenu from '../../Components/Overlays/DropdownMenu.vue';
import EmptyState from '../../Components/Feedback/EmptyState.vue';
import FileUpload from '../../Components/Forms/FileUpload.vue';
import FormSection from '../../Components/Forms/FormSection.vue';
import Icon from '../../Components/Icons/Icon.vue';
import IconButton from '../../Components/UI/IconButton.vue';
import MaskedInput from '../../Components/Forms/MaskedInput.vue';
import Modal from '../../Components/Overlays/Modal.vue';
import NumberInput from '../../Components/Forms/NumberInput.vue';
import OptionCards from '../../Components/Forms/OptionCards.vue';
import PageHeader from '../../Components/Layout/PageHeader.vue';
import Pagination from '../../Components/Data/Pagination.vue';
import ProgressBar from '../../Components/UI/ProgressBar.vue';
import RadioInput from '../../Components/Forms/RadioInput.vue';
import RepeatableList from '../../Components/Data/RepeatableList.vue';
import SearchInput from '../../Components/Forms/SearchInput.vue';
import Section from '../../Components/StyleGuide/Section.vue';
import SegmentedControl from '../../Components/Forms/SegmentedControl.vue';
import Select from '../../Components/Forms/Select.vue';
import SelectInput from '../../Components/Forms/SelectInput.vue';
import Skeleton from '../../Components/UI/Skeleton.vue';
import StatCard from '../../Components/Data/StatCard.vue';
import StatusPill from '../../Components/UI/StatusPill.vue';
import Stepper from '../../Components/Navigation/Stepper.vue';
import Tabs from '../../Components/Navigation/Tabs.vue';
import TagInput from '../../Components/Forms/TagInput.vue';
import TextareaInput from '../../Components/Forms/TextareaInput.vue';
import TextInput from '../../Components/Forms/TextInput.vue';
import Timeline from '../../Components/Data/Timeline.vue';
import ToastHost from '../../Components/Feedback/ToastHost.vue';
import ConfirmHost from '../../Components/Overlays/ConfirmHost.vue';
import ToggleSwitch from '../../Components/Forms/ToggleSwitch.vue';
import { ICONS } from '../../Components/Icons/icons';
import { useConfirm } from '../../composables/useConfirm';
import { useToast } from '../../composables/useToast';

const toast = useToast();
const { confirm } = useConfirm();

/* ---- demo state ---- */
const modal = ref(null);
const drawer = ref(false);
const tab = ref('resumo');
const pillTab = ref('todos');
const step = ref(1);
const search = ref('');
const text = ref('Maria Silva');
const email = ref('');
const cpf = ref('');
const cnpj = ref('');
const phone = ref('11987654321');
const days = ref(7);
const amount = ref('1.250,00');
const notes = ref('');
const nativeSelect = ref('normal');
const single = ref('');
const searchable = ref('3');
const multi = ref(['ana', 'carla']);
const grouped = ref('');
const remoteValue = ref('');
const remoteQuery = ref('');
const tags = ref(['urgente', 'fiscal']);
const creatable = ref([]);
const creatableOptions = ref([{ value: 'mei', label: 'MEI' }, { value: 'simples', label: 'Simples Nacional' }]);
const priority = ref('normal');
const channel = ref('email');
const view = ref('list');
const checked = ref(true);
const partial = ref(false);
const toggled = ref(true);
const radio = ref('a');
const date = ref('2026-12-05');
const emptyDate = ref('');
const range = ref({ start: '', end: '' });
const calendarDate = ref('');
const file = ref(null);
const files = ref([]);
const sortState = ref({ key: 'due', direction: 'asc' });
const items = ref([
    { title: 'Coletar documentos iniciais', days: 2, priority: 'high' },
    { title: 'Conferir cadastro', days: 5, priority: 'normal' },
]);
const listErrors = { 'items.1.title': 'Informe o título da tarefa.' };

const people = [
    { value: 'ana', label: 'Ana Costa', description: 'Gestora' },
    { value: 'bruno', label: 'Bruno Lima', description: 'Profissional' },
    { value: 'carla', label: 'Carla Mendes', description: 'Financeiro' },
    { value: 'diego', label: 'Diego Souza', description: 'Assistente', disabled: true },
    { value: 'elisa', label: 'Elisa Prado', description: 'Profissional' },
];
const clients = [
    { value: '1', label: 'Maria Silva', description: 'CPF 123.456.789-00' },
    { value: '2', label: 'Acme Ltda', description: 'CNPJ 12.345.678/0001-90' },
    { value: '3', label: 'João Pereira', description: 'CPF 987.654.321-00' },
    { value: '4', label: 'Mercado Bom Preço', description: 'CNPJ 98.765.432/0001-10' },
    { value: '5', label: 'Árvore Consultoria', description: 'CNPJ 11.222.333/0001-44' },
    { value: '6', label: 'Padaria Estrela', description: 'CNPJ 55.666.777/0001-88' },
    { value: '7', label: 'Clínica Vida', description: 'CNPJ 22.333.444/0001-55' },
    { value: '8', label: 'Studio Aurora', description: 'CNPJ 33.444.555/0001-66' },
];
const groupedOptions = [
    { value: 'cpf', label: 'CPF', group: 'Pessoa física' },
    { value: 'rg', label: 'RG', group: 'Pessoa física' },
    { value: 'cnpj', label: 'Cartão CNPJ', group: 'Pessoa jurídica' },
    { value: 'contrato', label: 'Contrato social', group: 'Pessoa jurídica' },
    { value: 'balanco', label: 'Balanço', group: 'Contábil' },
];
const remoteOptions = computed(() => clients.filter((client) => client.label.toLowerCase().includes(remoteQuery.value.toLowerCase())).slice(0, 4));
const priorities = [
    { value: 'low', label: 'Baixa' },
    { value: 'normal', label: 'Normal' },
    { value: 'high', label: 'Alta', tone: 'warning' },
    { value: 'critical', label: 'Crítica', tone: 'danger' },
];
const channels = [
    { value: 'email', label: 'E-mail', description: 'Registro formal, com histórico.', icon: 'mail' },
    { value: 'whatsapp', label: 'WhatsApp', description: 'Abre a conversa com a mensagem pronta.', icon: 'message' },
    { value: 'portal', label: 'Portal do cliente', description: 'O cliente vê ao entrar no portal.', icon: 'link' },
];

const colors = [
    { name: 'Marca', token: 'blue-600', hex: '#2563EB', description: 'Ação principal, links, foco' },
    { name: 'Marca escura', token: 'blue-800', hex: '#1E40A3', description: 'Hover e ênfase' },
    { name: 'Apoio', token: 'teal-600', hex: '#0F766E', description: 'Indicadores secundários' },
    { name: 'Texto', token: 'slate-900', hex: '#0F172A', description: 'Títulos e valores' },
    { name: 'Texto de apoio', token: 'slate-500', hex: '#64748B', description: 'Legendas e rótulos' },
    { name: 'Borda', token: 'slate-200', hex: '#E1E7EF', description: 'Divisores e cartões' },
    { name: 'Fundo', token: 'slate-50', hex: '#F7F9FC', description: 'Fundo da aplicação' },
    { name: 'Sucesso', token: 'emerald-600', hex: '#059669', description: 'Pago, aprovado, concluído' },
    { name: 'Atenção', token: 'amber-500', hex: '#F59E0B', description: 'Pendente, a vencer' },
    { name: 'Erro', token: 'red-600', hex: '#DC2626', description: 'Recusado, vencido, bloqueio' },
];

const sections = [
    ['fundamentos', 'Fundamentos'],
    ['botoes', 'Botões e ícones'],
    ['status', 'Status e etiquetas'],
    ['texto', 'Campos de texto'],
    ['selecao', 'Seleção'],
    ['datas', 'Datas'],
    ['arquivos', 'Arquivos'],
    ['listas', 'Listas repetíveis'],
    ['overlays', 'Janelas e menus'],
    ['dados', 'Dados'],
    ['navegacao', 'Navegação'],
    ['feedback', 'Feedback'],
];

const tableColumns = [
    { key: 'client', label: 'Cliente', sortable: true },
    { key: 'document', label: 'Documento' },
    { key: 'status', label: 'Status' },
    { key: 'due', label: 'Prazo', sortable: true, align: 'right' },
    { key: 'actions', label: '', align: 'right' },
];
const tableRows = computed(() => {
    const rows = [
        { id: 1, client: 'Maria Silva', document: 'Contrato social', status: 'approved', due: '2026-12-26' },
        { id: 2, client: 'Acme Ltda', document: 'Comprovante fiscal', status: 'pending', due: '2026-12-29' },
        { id: 3, client: 'João Pereira', document: 'Procuração', status: 'overdue', due: '2026-12-04' },
    ];
    const { key, direction } = sortState.value;

    return [...rows].sort((a, b) => String(a[key]).localeCompare(String(b[key])) * (direction === 'asc' ? 1 : -1));
});

function sortBy(key) {
    sortState.value = { key, direction: sortState.value.key === key && sortState.value.direction === 'asc' ? 'desc' : 'asc' };
}

const menuItems = [
    { label: 'Visualizar', icon: 'eye' },
    { label: 'Editar', icon: 'edit' },
    { label: 'Duplicar', icon: 'copy' },
    { separator: true },
    { label: 'Cancelar solicitação', icon: 'trash', danger: true },
];

const timeline = [
    { title: 'Documento aprovado', description: 'Contrato social conferido por Ana Costa.', meta: 'Hoje, 14:32', icon: 'check-circle', tone: 'success' },
    { title: 'Cliente enviou arquivo', meta: 'Hoje, 11:05', icon: 'upload', tone: 'primary' },
    { title: 'Cobrança vencida', description: 'Honorários de novembro em aberto há 3 dias.', meta: 'Ontem', icon: 'alert', tone: 'warning' },
    { title: 'Solicitação criada', meta: '28/11/2026', icon: 'inbox' },
];

async function removeDemo() {
    if (await confirm({ title: 'Cancelar esta solicitação?', message: 'O cliente deixa de ver os itens pendentes no portal. Você pode criar outra depois.', confirmLabel: 'Cancelar solicitação', cancelLabel: 'Manter', tone: 'danger' })) {
        toast.success('Solicitação cancelada', { message: 'O cliente foi avisado pelo portal.' });
    }
}

function addTag(label) {
    const value = label.toLowerCase();

    creatableOptions.value.push({ value, label });
    creatable.value = [...creatable.value, value];
}
</script>

<template>
    <Head title="Design system" />
    <main class="min-h-screen bg-slate-50 text-slate-900">
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-[1400px] flex-col gap-3 px-4 py-8 sm:px-6 lg:px-8">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-blue-700 text-base font-bold text-white shadow-sm shadow-blue-900/25">D</span>
                    <span class="text-lg font-semibold tracking-tight">Docflow</span>
                    <Badge tone="primary" size="sm">Design system</Badge>
                </div>
                <h1 class="mt-3 text-3xl font-semibold tracking-tight">Componentes vivos</h1>
                <p class="max-w-3xl text-[15px] leading-7 text-slate-500">
                    Tudo que existe na interface, funcionando de verdade. Use estes componentes em vez de montar campos e janelas à mão: eles já cuidam de teclado, foco, erros e telas pequenas.
                </p>
            </div>
        </header>

        <div class="mx-auto grid max-w-[1400px] gap-8 px-4 py-8 sm:px-6 lg:grid-cols-[200px_1fr] lg:px-8">
            <aside class="hidden self-start lg:sticky lg:top-6 lg:block">
                <nav aria-label="Seções" class="grid gap-0.5">
                    <a v-for="[id, name] in sections" :key="id" :href="`#${id}`" class="focus-ring rounded-lg px-3 py-1.5 text-sm font-medium text-slate-600 hover:bg-white hover:text-slate-900">{{ name }}</a>
                </nav>
            </aside>

            <div class="grid min-w-0 gap-14">
                <!-- Fundamentos -->
                <Section id="fundamentos" title="Fundamentos" description="Cores, tipografia, raios e sombras. Os tokens ficam em resources/css/app.css (@theme) e valem para toda a aplicação.">
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                        <ColorSwatch v-for="color in colors" :key="color.token" v-bind="color" />
                    </div>
                    <div class="grid gap-4 lg:grid-cols-2">
                        <Demo title="Tipografia" note="Inter · títulos em semibold, números tabulares">
                            <div class="grid grid-cols-1 gap-3">
                                <p class="text-3xl font-semibold tracking-tight">Título de página</p>
                                <p class="text-xl font-semibold tracking-tight">Título de seção</p>
                                <p class="text-[15px] font-semibold">Título de cartão</p>
                                <p class="text-sm text-slate-700">Texto padrão para formulários e tabelas, 14 px com entrelinha confortável.</p>
                                <p class="text-[13px] font-medium text-slate-700">Rótulo de campo</p>
                                <p class="text-xs text-slate-500">Texto de apoio, dicas e metadados</p>
                                <p class="text-2xl font-semibold tabular-nums">R$ 12.480,00 <span class="text-sm font-normal text-slate-500">· 1.234 clientes</span></p>
                            </div>
                        </Demo>
                        <Demo title="Raios e sombras" note="10 px nos controles, 12 px nos cartões, 16 px nas janelas">
                            <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                                <div v-for="[label, classes] in [['xs', 'shadow-xs rounded-lg'], ['sm', 'shadow-sm rounded-xl'], ['md', 'shadow-md rounded-xl'], ['lg', 'shadow-lg rounded-2xl']]" :key="label" :class="['flex h-20 items-center justify-center border border-slate-200 bg-white text-xs font-medium text-slate-500', classes]">{{ label }}</div>
                            </div>
                            <p class="mt-4 text-xs text-slate-500">Foco sempre visível: anel azul de 2 px no teclado e halo suave nos campos.</p>
                        </Demo>
                    </div>
                </Section>

                <!-- Botões -->
                <Section id="botoes" title="Botões e ícones" description="Uma ação principal por tela. Verbos claros: “Salvar alterações”, não “Enviar”.">
                    <Demo title="Variantes">
                        <div class="flex flex-wrap items-center gap-3">
                            <Button>Primário</Button>
                            <Button variant="secondary">Secundário</Button>
                            <Button variant="soft">Suave</Button>
                            <Button variant="ghost">Fantasma</Button>
                            <Button variant="danger">Excluir</Button>
                            <Button variant="danger-soft">Remover</Button>
                            <Button variant="link">Link</Button>
                            <Button disabled>Desabilitado</Button>
                            <Button loading>Salvando</Button>
                        </div>
                    </Demo>
                    <Demo title="Tamanhos e ícones">
                        <div class="flex flex-wrap items-center gap-3">
                            <Button size="xs" icon="plus">Extra pequeno</Button>
                            <Button size="sm" icon="plus">Pequeno</Button>
                            <Button icon="plus">Médio</Button>
                            <Button size="lg" icon-right="arrow-right">Grande</Button>
                            <IconButton label="Editar" icon="edit" />
                            <IconButton label="Copiar" icon="copy" variant="ghost" />
                            <IconButton label="Remover" icon="trash" variant="danger" />
                        </div>
                    </Demo>
                    <Demo title="Biblioteca de ícones" :note="`${Object.keys(ICONS).length} ícones · <Icon name=&quot;…&quot; />`">
                        <div class="grid grid-cols-3 gap-2 sm:grid-cols-6 lg:grid-cols-10">
                            <div v-for="name in Object.keys(ICONS)" :key="name" class="flex flex-col items-center gap-1.5 rounded-lg border border-slate-100 p-2.5 text-slate-600" :title="name">
                                <Icon :name="name" :size="20" />
                                <span class="w-full truncate text-center text-[10px] text-slate-400">{{ name }}</span>
                            </div>
                        </div>
                    </Demo>
                </Section>

                <!-- Status -->
                <Section id="status" title="Status e etiquetas" description="O texto vem do servidor (campo *_label). Os componentes só cuidam de cor.">
                    <Demo title="Badges, chips e status">
                        <div class="grid gap-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <Badge>Neutro</Badge><Badge tone="primary">Primário</Badge><Badge tone="success" dot>Aprovado</Badge><Badge tone="warning" dot>Pendente</Badge><Badge tone="danger" dot>Atrasado</Badge><Badge tone="info">Info</Badge><Badge tone="secondary" size="sm">Pequeno</Badge>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <StatusPill status="pending" /><StatusPill status="approved" /><StatusPill status="overdue" /><StatusPill status="in_progress" label="Em execução" /><StatusPill status="cancelled" />
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <Chip>fiscal</Chip><Chip removable>urgente</Chip><Chip tone="neutral" removable>Simples Nacional</Chip>
                                <span class="flex -space-x-2"><Avatar name="Ana Costa" /><Avatar name="Bruno Lima" /><Avatar name="Carla Mendes" /><Avatar name="Diego Souza" /></span>
                            </div>
                        </div>
                    </Demo>
                </Section>

                <!-- Texto -->
                <Section id="texto" title="Campos de texto" description="Rótulo sempre visível, erro abaixo do campo, dica quando ajuda. Máscaras brasileiras prontas.">
                    <div class="grid gap-4 lg:grid-cols-2">
                        <Demo title="Texto">
                            <div class="grid gap-4">
                                <TextInput id="sg-name" v-model="text" label="Nome" required hint="Como aparece nas listas." />
                                <TextInput id="sg-email" v-model="email" label="E-mail" icon="mail" placeholder="nome@escritorio.com.br" error="Informe um e-mail válido." />
                                <TextInput id="sg-site" model-value="docflow.com.br" label="Endereço" prefix="https://" disabled />
                                <SearchInput v-model="search" placeholder="Buscar clientes" />
                                <TextareaInput id="sg-notes" v-model="notes" label="Observações" optional :maxlength="200" placeholder="Cresce conforme você escreve" />
                            </div>
                        </Demo>
                        <Demo title="Números e documentos">
                            <div class="grid gap-4">
                                <MaskedInput id="sg-cpf" v-model="cpf" mask="cpf" label="CPF" />
                                <MaskedInput id="sg-cnpj" v-model="cnpj" mask="cpf-cnpj" label="CPF ou CNPJ" hint="Detecta pelo tamanho." />
                                <MaskedInput id="sg-phone" v-model="phone" mask="phone" label="Telefone" />
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <CurrencyInput id="sg-amount" v-model="amount" label="Valor" />
                                    <NumberInput id="sg-days" v-model="days" label="Prazo" suffix="dias" :min="0" :max="365" />
                                </div>
                            </div>
                        </Demo>
                    </div>
                </Section>

                <!-- Seleção -->
                <Section id="selecao" title="Seleção" description="Use SegmentedControl para 2–5 opções curtas, Select para listas longas e OptionCards quando cada opção precisa de explicação.">
                    <div class="grid gap-4 lg:grid-cols-2">
                        <Demo title="Select simples e com busca" note="↑ ↓ Enter Esc · digite para filtrar">
                            <div class="grid gap-4">
                                <Select id="sg-single" v-model="single" label="Responsável" :options="people" placeholder="Selecione uma pessoa" clearable />
                                <Select id="sg-search" v-model="searchable" label="Cliente" :options="clients" searchable clearable search-placeholder="Buscar por nome ou documento…" />
                                <Select id="sg-group" v-model="grouped" label="Tipo de documento" :options="groupedOptions" searchable />
                                <Select id="sg-error" model-value="" label="Categoria" :options="people" required error="Escolha uma categoria." />
                            </div>
                        </Demo>
                        <Demo title="Seleção múltipla" note="Chips · selecionar todos · limite">
                            <div class="grid gap-4">
                                <Select id="sg-multi" v-model="multi" label="Equipe do caso" :options="people" multiple select-all clearable placeholder="Quem participa?" />
                                <Select id="sg-multi-max" :model-value="['1']" label="Clientes (máx. 3)" :options="clients" multiple :max-items="3" />
                                <Select id="sg-creatable" v-model="creatable" label="Etiquetas" :options="creatableOptions" multiple creatable placeholder="Escolha ou crie" @create="addTag" />
                                <Select id="sg-remote" v-model="remoteValue" label="Busca no servidor" :options="remoteOptions" remote clearable search-placeholder="Digite 2 letras…" @search="remoteQuery = $event" />
                            </div>
                        </Demo>
                        <Demo title="Escolha rápida">
                            <div class="grid gap-5">
                                <SegmentedControl id="sg-priority" v-model="priority" label="Prioridade" :options="priorities" />
                                <SegmentedControl v-model="view" :options="[{ value: 'list', label: 'Lista', icon: 'list' }, { value: 'cal', label: 'Calendário', icon: 'calendar' }]" size="sm" />
                                <SelectInput id="sg-native" v-model="nativeSelect" label="Select nativo" :options="priorities" hint="Para formulários simples e celular." />
                                <TagInput id="sg-tags" v-model="tags" label="Palavras-chave" hint="Enter ou vírgula adiciona." />
                            </div>
                        </Demo>
                        <Demo title="Cartões de opção">
                            <OptionCards v-model="channel" label="Canal de envio" :options="channels" :columns="1" />
                            <div class="mt-5 grid gap-1">
                                <CheckboxInput v-model="checked" label="Notificar o responsável" description="Ele recebe um aviso no sino." />
                                <CheckboxInput v-model="partial" label="Selecionar todos" indeterminate />
                                <ToggleSwitch v-model="toggled" label="Modelo ativo" description="Modelos inativos não aparecem para uso." />
                                <div class="flex gap-4"><RadioInput v-model="radio" value="a" name="sg-radio" label="Mensal" /><RadioInput v-model="radio" value="b" name="sg-radio" label="Anual" /></div>
                            </div>
                        </Demo>
                    </div>
                </Section>

                <!-- Datas -->
                <Section id="datas" title="Datas" description="O usuário digita 25122026 ou escolhe no calendário. O valor enviado ao servidor é sempre AAAA-MM-DD; a tela mostra dd/mm/aaaa.">
                    <div class="grid gap-4 lg:grid-cols-2">
                        <Demo title="Data e período">
                            <div class="grid gap-4">
                                <DatePicker id="sg-date" v-model="date" label="Vencimento" :hint="`Valor enviado: ${date || 'vazio'}`" />
                                <DatePicker id="sg-date-empty" v-model="emptyDate" label="Prazo final" optional :min="date" />
                                <DateRangePicker id="sg-range" v-model="range" label="Período" />
                            </div>
                        </Demo>
                        <Demo title="Calendário avulso" note="Setas, PageUp e PageDown no teclado">
                            <Calendar v-model="calendarDate" />
                        </Demo>
                    </div>
                </Section>

                <!-- Arquivos -->
                <Section id="arquivos" title="Arquivos" description="Arrastar e soltar, validação de tipo e tamanho antes de enviar.">
                    <div class="grid gap-4 lg:grid-cols-2">
                        <Demo title="Um arquivo"><FileUpload id="sg-file" v-model="file" label="Documento" required /></Demo>
                        <Demo title="Vários arquivos"><FileUpload id="sg-files" v-model="files" label="Anexos" multiple :max-size-mb="5" /></Demo>
                    </div>
                </Section>

                <!-- Listas -->
                <Section id="listas" title="Listas repetíveis" description="Para qualquer “adicionar mais um”: tarefas de um modelo, itens de uma solicitação, parcelas. Arraste pela alça ou use ↑ ↓ com ela focada.">
                    <Demo title="RepeatableList" note="Duplicar, remover, mínimo de 1, erro por linha">
                        <RepeatableList v-model="items" :create-item="() => ({ title: '', days: 0, priority: 'normal' })" :errors="listErrors" :min="1" item-label="Tarefa" add-label="Adicionar tarefa">
                            <template #row="{ item, index, errors }">
                                <div class="grid grid-cols-1 gap-3">
                                    <TextInput :id="`sg-item-title-${index}`" v-model="item.title" label="Título" required :error="errors.title" />
                                    <div class="grid gap-3 sm:grid-cols-[11rem_minmax(0,1fr)]">
                                        <NumberInput :id="`sg-item-days-${index}`" v-model="item.days" label="Prazo" suffix="dias" :min="0" />
                                        <SegmentedControl v-model="item.priority" label="Prioridade" size="sm" :options="priorities" />
                                    </div>
                                </div>
                            </template>
                        </RepeatableList>
                    </Demo>
                    <Demo title="Receita de formulário em janela" note="Modal xl + FormSection inline + RepeatableList">
                        <Button icon="copy" variant="secondary" @click="modal = 'form'">Abrir exemplo completo</Button>
                    </Demo>
                </Section>

                <!-- Overlays -->
                <Section id="overlays" title="Janelas e menus" description="Esc fecha, o foco fica preso dentro da janela e volta ao botão de origem. No celular, as janelas sobem como folha.">
                    <Demo title="Modal, painel lateral e confirmação">
                        <div class="flex flex-wrap items-center gap-3">
                            <Button variant="secondary" @click="modal = 'sm'">Modal pequeno</Button>
                            <Button variant="secondary" @click="modal = 'lg'">Modal largo</Button>
                            <Button variant="secondary" @click="drawer = true">Painel lateral</Button>
                            <Button variant="danger-soft" icon="trash" @click="removeDemo">Pedir confirmação</Button>
                            <DropdownMenu label="Ações" :items="menuItems" />
                            <DropdownMenu icon-only :items="menuItems" />
                        </div>
                    </Demo>
                </Section>

                <!-- Dados -->
                <Section id="dados" title="Dados" description="Tabelas com ordenação, indicadores, linha do tempo e estados vazios.">
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <StatCard label="A receber" value="R$ 48.200" icon="dollar" tone="success" :trend="12" hint="vs. mês anterior" />
                        <StatCard label="Em atraso" value="R$ 6.450" icon="alert" tone="danger" :trend="8" invert-trend hint="vs. mês anterior" />
                        <StatCard label="Tarefas abertas" value="37" icon="tasks" hint="9 vencem esta semana" />
                        <StatCard label="Clientes ativos" value="214" icon="users" tone="neutral" :trend="-2" />
                    </div>
                    <DataTable :columns="tableColumns" :rows="tableRows" :sort="sortState" @sort="sortBy">
                        <template #cell-client="{ row }"><span class="font-semibold text-slate-900">{{ row.client }}</span></template>
                        <template #cell-status="{ row }"><StatusPill :status="row.status" /></template>
                        <template #cell-due="{ row }"><DisplayDate :value="row.due" /></template>
                        <template #cell-actions><DropdownMenu icon-only :items="menuItems" /></template>
                        <template #footer><Pagination :current-page="3" :total-pages="12" :total="178" :navigate="false" /></template>
                    </DataTable>
                    <div class="grid gap-4 lg:grid-cols-2">
                        <Demo title="Linha do tempo"><Timeline :items="timeline" /></Demo>
                        <Demo title="Progresso e carregamento">
                            <div class="grid gap-5">
                                <ProgressBar label="Documentos recebidos" :value="7" :max="10" show-value />
                                <ProgressBar label="Cota de armazenamento" :value="92" tone="warning" show-value />
                                <div class="grid gap-2"><Skeleton class-name="h-4 w-2/3" /><Skeleton class-name="h-4 w-full" /><Skeleton class-name="h-4 w-1/2" /></div>
                            </div>
                        </Demo>
                    </div>
                    <Card title="Estado vazio"><EmptyState title="Nenhuma solicitação ainda" description="Peça documentos ao cliente e acompanhe o que já chegou." action-label="Nova solicitação" /></Card>
                </Section>

                <!-- Navegação -->
                <Section id="navegacao" title="Navegação" description="Abas, etapas e trilha de navegação.">
                    <div class="grid gap-4 lg:grid-cols-2">
                        <Demo title="Abas">
                            <Tabs v-model="tab" :tabs="[{ label: 'Resumo', value: 'resumo' }, { label: 'Documentos', value: 'documentos', count: 4 }, { label: 'Histórico', value: 'historico' }]"><p class="text-sm text-slate-600">Conteúdo da aba “{{ tab }}”.</p></Tabs>
                            <div class="mt-4"><Tabs v-model="pillTab" variant="pills" :tabs="[{ label: 'Todos', value: 'todos' }, { label: 'Abertos', value: 'abertos', count: 12 }, { label: 'Pagos', value: 'pagos' }]" /></div>
                        </Demo>
                        <Demo title="Etapas e trilha">
                            <Stepper :steps="[{ label: 'Cliente' }, { label: 'Itens' }, { label: 'Revisão' }]" :current="step" />
                            <div class="mt-3 flex gap-2"><Button size="xs" variant="secondary" @click="step = Math.max(0, step - 1)">Voltar</Button><Button size="xs" @click="step = Math.min(3, step + 1)">Avançar</Button></div>
                            <div class="mt-5"><Breadcrumbs :items="[{ label: 'Clientes', href: '#' }, { label: 'Acme Ltda', href: '#' }, { label: 'Documentos' }]" /></div>
                            <div class="mt-5"><PageHeader title="Título da página" description="Descrição curta do que se faz aqui."><Button size="sm" icon="plus">Novo</Button></PageHeader></div>
                        </Demo>
                    </div>
                </Section>

                <!-- Feedback -->
                <Section id="feedback" title="Feedback" description="Avisos na página para contexto e toasts para confirmar o que acabou de acontecer. Erros dizem o que fazer, sem pedir desculpas.">
                    <div class="grid grid-cols-1 gap-3">
                        <Alert tone="info" title="Prazo ajustado">Os vencimentos foram recalculados a partir de 05/12/2026.</Alert>
                        <Alert tone="success">Modelo salvo.</Alert>
                        <Alert tone="warning" title="Documento perto de vencer"><template #default>A certidão vence em 7 dias.</template><template #actions><Button size="xs" variant="secondary">Solicitar nova</Button></template></Alert>
                        <Alert tone="danger" dismissible title="Não foi possível enviar">Verifique o consentimento do cliente para este canal e tente novamente.</Alert>
                    </div>
                    <Demo title="Toasts">
                        <div class="flex flex-wrap gap-3">
                            <Button variant="secondary" @click="toast.success('Modelo salvo', { message: '3 tarefas prontas para uso.' })">Sucesso</Button>
                            <Button variant="secondary" @click="toast.info('Sincronizando documentos')">Informação</Button>
                            <Button variant="secondary" @click="toast.warning('Cota de armazenamento em 92%')">Atenção</Button>
                            <Button variant="secondary" @click="toast.danger('Falha ao enviar', { message: 'Tente novamente em instantes.' })">Erro</Button>
                        </div>
                    </Demo>
                </Section>
            </div>
        </div>

        <!-- Modals -->
        <Modal v-if="modal === 'sm'" open size="sm" icon="info" title="Reativar contrato?" description="A cobrança recorrente volta a ser gerada." @close="modal = null">
            <p class="text-sm leading-6 text-slate-600">As próximas parcelas serão criadas a partir do próximo vencimento.</p>
            <template #actions><Button @click="modal = null">Reativar</Button></template>
        </Modal>
        <Modal v-if="modal === 'lg'" open icon="user" title="Novo contato" description="Quem recebe mensagens e cobranças deste cliente." @close="modal = null">
            <div class="grid gap-4 sm:grid-cols-2">
                <TextInput id="m-name" model-value="" label="Nome" required />
                <TextInput id="m-role" model-value="" label="Cargo" optional />
                <TextInput id="m-mail" model-value="" label="E-mail" icon="mail" />
                <MaskedInput id="m-phone" model-value="" mask="phone" label="Telefone" />
            </div>
            <template #actions><Button @click="modal = null">Salvar contato</Button></template>
        </Modal>
        <Modal v-if="modal === 'form'" open persistent size="xl" icon="copy" title="Novo modelo de tarefas" description="Monte a sequência e defina o prazo de cada tarefa." @close="modal = null">
            <FormSection inline title="Informações" description="Como o modelo aparece para a equipe.">
                <TextInput id="f-name" model-value="Onboarding de cliente" label="Nome do modelo" required />
                <SegmentedControl v-model="priority" label="Prioridade padrão" :options="priorities" />
            </FormSection>
            <FormSection inline title="Tarefas do modelo" description="Arraste pela alça para reordenar.">
                <RepeatableList v-model="items" :create-item="() => ({ title: '', days: 0, priority: 'normal' })" :min="1" item-label="Tarefa" add-label="Adicionar tarefa">
                    <template #row="{ item, index }">
                        <div class="grid grid-cols-1 gap-3">
                            <TextInput :id="`f-title-${index}`" v-model="item.title" label="Título" required />
                            <div class="grid gap-3 sm:grid-cols-[11rem_minmax(0,1fr)]">
                                <NumberInput :id="`f-days-${index}`" v-model="item.days" label="Prazo" suffix="dias" :min="0" />
                                <SegmentedControl v-model="item.priority" label="Prioridade" size="sm" :options="priorities" />
                            </div>
                        </div>
                    </template>
                </RepeatableList>
            </FormSection>
            <template #footer-start><span class="tabular-nums">{{ items.length }} tarefas</span></template>
            <template #actions><Button @click="modal = null">Criar modelo</Button></template>
        </Modal>
        <Drawer v-if="drawer" open title="Detalhes da solicitação" description="Acme Ltda · aberta em 28/11/2026" @close="drawer = false">
            <Timeline :items="timeline" />
            <template #footer><div class="flex justify-end gap-2"><Button variant="secondary" @click="drawer = false">Fechar</Button><Button>Aprovar tudo</Button></div></template>
        </Drawer>

        <ToastHost />
        <ConfirmHost />
    </main>
</template>
