<?php
namespace GreenAir\Services;

/**
 * BotanicalGuideService — Base de fichas botânicas curadas para a Enciclopédia de Espécies
 * Enriquece qualquer espécie da tabela `tree_species` com origem, família botânica,
 * época de floração, compatibilidade com calçadas/fiação e serviços ecossistêmicos,
 * mantendo degradação elegante para espécies recém-cadastradas pela comunidade.
 *
 * @package GreenAir\Services
 */
class BotanicalGuideService
{
    /**
     * Retorna a ficha botânica enriquecida para uma espécie do catálogo
     *
     * @return array{
     *   curated: bool,
     *   origin: string,
     *   origin_slug: string,
     *   family: string,
     *   flowering: string,
     *   typical_size: string,
     *   sidewalk_suitability: string,
     *   ecological_benefits: string,
     *   summary: string
     * }
     */
    public static function profileFor(string $commonName, ?string $scientificName = null): array
    {
        $comNorm = self::normalize($commonName);
        $sciNorm = self::normalize((string) ($scientificName ?? ''));

        foreach (self::curatedEntries() as $entry) {
            foreach ($entry['keywords'] as $kw) {
                if (
                    ($comNorm !== '' && (str_contains($comNorm, $kw) || $comNorm === $kw))
                    || ($sciNorm !== '' && (str_contains($sciNorm, $kw) || $sciNorm === $kw))
                ) {
                    return [
                        'curated'              => true,
                        'origin'               => $entry['origin'],
                        'origin_slug'          => str_starts_with(mb_strtolower($entry['origin']), 'nativa') ? 'nativa' : 'exotica',
                        'family'               => $entry['family'],
                        'flowering'            => $entry['flowering'],
                        'typical_size'         => $entry['typical_size'],
                        'sidewalk_suitability' => $entry['sidewalk_suitability'],
                        'ecological_benefits'  => $entry['ecological_benefits'],
                        'summary'              => $entry['summary'],
                    ];
                }
            }
        }

        // Ficha editorial dinâmica para espécies ainda sem monografia curada
        return [
            'curated'              => false,
            'origin'               => 'Em levantamento comunitário',
            'origin_slug'          => 'outras',
            'family'               => $scientificName ? explode(' ', trim($scientificName))[0] . ' (gênero)' : 'A classificar',
            'flowering'            => 'Observação em campo',
            'typical_size'         => 'Variável conforme exemplares',
            'sidewalk_suitability' => 'Avaliar porte, raiz e fiação local antes do plantio',
            'ecological_benefits'  => 'Sombra urbana, sequestro de carbono, regulação microclimática e abrigo para avifauna.',
            'summary'              => sprintf(
                '%s%s integra o acervo colaborativo do Green Air. Os dados ecológicos abaixo refletem os exemplares georreferenciados em tempo real pela comunidade.',
                $commonName,
                $scientificName ? " ({$scientificName})" : ''
            ),
        ];
    }

    /**
     * Catálogo curado de espécies arbóreas frequentes na arborização urbana brasileira
     */
    private static function curatedEntries(): array
    {
        return [
            [
                'keywords'             => ['ipe amarelo', 'handroanthus chrysotrichus', 'handroanthus albus', 'tabebuia chrysotricha'],
                'origin'               => 'Nativa do Brasil',
                'family'               => 'Bignoniaceae',
                'flowering'            => 'Julho a Outubro (seca/primavera)',
                'typical_size'         => 'Médio a Grande (6 a 14 m)',
                'sidewalk_suitability' => 'Boa para calçadas médias e largas; escolher variedades menores sob fiação.',
                'ecological_benefits'  => 'Néctar vital para abelhas nativas (mamangavas) e beija-flores no auge da estação seca.',
                'summary'              => 'Símbolo da arborização brasileira, o Ipê-Amarelo perde as folhas no inverno para florescer em cachos dourados intensos, criando marcos visuais marcantes nas vias urbanas.',
            ],
            [
                'keywords'             => ['ipe roxo', 'handroanthus impetiginosus', 'handroanthus heptaphyllus'],
                'origin'               => 'Nativa do Brasil',
                'family'               => 'Bignoniaceae',
                'flowering'            => 'Maio a Agosto (outono/inverno)',
                'typical_size'         => 'Grande (10 a 20 m)',
                'sidewalk_suitability' => 'Ideal para praças, parques, canteiros centrais e calçadas largas sem fiação baixa.',
                'ecological_benefits'  => 'Excelente sombreamento na primavera/verão, sequestro elevado de CO₂ e atração de polinizadores.',
                'summary'              => 'Árvore majestosa de floração roxo-lilás que antecipa a primavera urbana. Possui madeira densa e copa arredondada muito valorizada em corredores verdes.',
            ],
            [
                'keywords'             => ['ipe branco', 'tabebuia roseoalba'],
                'origin'               => 'Nativa do Brasil',
                'family'               => 'Bignoniaceae',
                'flowering'            => 'Agosto a Outubro (floração explosiva curta)',
                'typical_size'         => 'Pequeno a Médio (7 a 12 m)',
                'sidewalk_suitability' => 'Excelente para ruas residenciais e calçadas estreitas/médias por ter raízes pouco agressivas.',
                'ecological_benefits'  => 'Alta atração de abelhas sem ferrão e excelente adaptação a solos urbanos compactados.',
                'summary'              => 'Famoso pela floração branca efêmera e intensa que pode ocorrer mais de uma vez por estação após chuvas breves. Uma das nativas mais recomendadas para vias urbanas.',
            ],
            [
                'keywords'             => ['ipe rosa', 'handroanthus avellanedae', 'handroanthus pentaphyllus'],
                'origin'               => 'Nativa do Brasil',
                'family'               => 'Bignoniaceae',
                'flowering'            => 'Junho a Setembro',
                'typical_size'         => 'Médio a Grande (8 a 18 m)',
                'sidewalk_suitability' => 'Recomendada para calçadas largas, parques e áreas sem rede aérea baixa.',
                'ecological_benefits'  => 'Fornece néctar abundante no inverno e ótima redução de ilhas de calor no verão.',
                'summary'              => 'Espécie caducifólia nativa de grande valor paisagístico, formando tapetes rosados sob a copa ao fim da floração.',
            ],
            [
                'keywords'             => ['pau brasil', 'paubrasilia echinata', 'caesalpinia echinata'],
                'origin'               => 'Nativa do Brasil (Mata Atlântica)',
                'family'               => 'Fabaceae',
                'flowering'            => 'Setembro a Novembro (flores amarelas perfumadas)',
                'typical_size'         => 'Médio a Grande (8 a 15 m)',
                'sidewalk_suitability' => 'Indicado para praças, escolas, parques e calçadas largas (possui acúleos nos ramos jovens).',
                'ecological_benefits'  => 'Espécie ameaçada de extinção: cada exemplar urbano contribui para conservação genética e educação ambiental.',
                'summary'              => 'Árvore nacional brasileira de altíssimo valor histórico e ecológico. Suas flores amarelas com mácula rubra atraem abelhas nativas e geram vagens de dispersão explosiva.',
            ],
            [
                'keywords'             => ['jacaranda', 'jacaranda mimosifolia', 'jacaranda cuspidifolia'],
                'origin'               => 'Nativa da América do Sul (adaptada no Brasil)',
                'family'               => 'Bignoniaceae',
                'flowering'            => 'Setembro a Novembro (primavera)',
                'typical_size'         => 'Médio a Grande (8 a 15 m)',
                'sidewalk_suitability' => 'Boa para avenidas, parques e calçadas médias/largas; raiz geralmente bem comportada.',
                'ecological_benefits'  => 'Copa leve com sombra filtrada agradável e forte visitação de abelhas e borboletas.',
                'summary'              => 'Conhecido pela folhagem delicada semelhante a samambaias e floração azul-violeta exuberante que tinge avenidas inteiras na primavera.',
            ],
            [
                'keywords'             => ['sibipiruna', 'cenostigma pluviosum', 'caesalpinia peltophoroides'],
                'origin'               => 'Nativa do Brasil (Mata Atlântica)',
                'family'               => 'Fabaceae',
                'flowering'            => 'Agosto a Novembro (cachos amarelos eretos)',
                'typical_size'         => 'Grande (10 a 16 m)',
                'sidewalk_suitability' => 'Requer canteiro amplo e calçadas largas (mín. 2,5 m) sem fiação baixa.',
                'ecological_benefits'  => 'Uma das campeãs em redução térmica urbana (sombra densa e ampla) e retenção de material particulado.',
                'summary'              => 'Espécie nativa emblemática das grandes cidades brasileiras, formando verdadeiros túneis verdes de sombreamento contínuo.',
            ],
            [
                'keywords'             => ['quaresmeira', 'pleroma granulosum', 'tibouchina granulosa'],
                'origin'               => 'Nativa do Brasil (Mata Atlântica)',
                'family'               => 'Melastomataceae',
                'flowering'            => 'Fevereiro a Abril e Junho a Agosto (duas florações/ano)',
                'typical_size'         => 'Pequeno a Médio (6 a 10 m)',
                'sidewalk_suitability' => 'Excelente para calçadas médias e ruas residenciais; raízes não danificam pavimentos.',
                'ecological_benefits'  => 'Floração prolongada duas vezes ao ano, essencial para abelhas nativas polinizadoras por vibração.',
                'summary'              => 'Uma das árvores urbanas mais versáteis do Sudeste e Sul brasileiro, cobrindo-se de flores roxas ou rosadas durante a Quaresma e novamente no inverno.',
            ],
            [
                'keywords'             => ['flamboyant', 'delonix regia'],
                'origin'               => 'Exótica adaptada (Madagascar)',
                'family'               => 'Fabaceae',
                'flowering'            => 'Outubro a Janeiro (verão)',
                'typical_size'         => 'Grande (8 a 14 m, copa muito larga)',
                'sidewalk_suitability' => 'Exclusiva para praças e parques amplos; raízes superficiais levantam calçadas estreitas.',
                'ecological_benefits'  => 'Copa em formato de guarda-chuva oferece sombra extensa em praças abertas.',
                'summary'              => 'Famosa pelas flores vermelho-alaranjadas vibrantes no verão e copa extremamente ampla. Deve ser reservada para áreas livres sem restrição de solo.',
            ],
            [
                'keywords'             => ['oiti', 'moquilea tomentosa', 'licania tomentosa'],
                'origin'               => 'Nativa do Brasil (Nordeste/Mata Atlântica)',
                'family'               => 'Chrysobalanaceae',
                'flowering'            => 'Junho a Agosto (frutos no verão)',
                'typical_size'         => 'Médio a Grande (8 a 15 m)',
                'sidewalk_suitability' => 'Muito resistente à poluição e poda; excelente para calçadas médias/largas.',
                'ecological_benefits'  => 'Folhagem perene com sombra o ano inteiro, frutos apreciados por morcegos frugívoros e aves.',
                'summary'              => 'Espécie nativa extremamente rústica e tolerante ao calor urbano, amplamente adotada em corredores viários de todo o Brasil.',
            ],
            [
                'keywords'             => ['pau ferro', 'libidibia ferrea', 'caesalpinia ferrea'],
                'origin'               => 'Nativa do Brasil',
                'family'               => 'Fabaceae',
                'flowering'            => 'Novembro a Fevereiro',
                'typical_size'         => 'Grande (10 a 20 m)',
                'sidewalk_suitability' => 'Ideal para parques, praças e canteiros largos devido ao tronco robusto.',
                'ecological_benefits'  => 'Longevidade centenária, tronco marmorizado ornamental e alto estoque de carbono.',
                'summary'              => 'Reconhecida pelo tronco liso escamado com manchas claras e escuras inconfundíveis, aliando beleza arquitetônica e altíssima resistência.',
            ],
            [
                'keywords'             => ['reseda', 'lagerstroemia indica'],
                'origin'               => 'Exótica adaptada (Ásia)',
                'family'               => 'Lythraceae',
                'flowering'            => 'Novembro a Março (verão)',
                'typical_size'         => 'Pequeno (3 a 6 m)',
                'sidewalk_suitability' => 'Excelente sob fiação elétrica e em calçadas estreitas.',
                'ecological_benefits'  => 'Floração longa no verão atraindo abelhas; baixa interferência em infraestrutura urbana.',
                'summary'              => 'Arvoreta ornamental muito empregada sob redes aéreas por manter porte compacto e florescer intensamente em tons de rosa, branco ou lilás.',
            ],
            [
                'keywords'             => ['manaca', 'pleroma mutabile', 'tibouchina mutabilis'],
                'origin'               => 'Nativa do Brasil (Mata Atlântica)',
                'family'               => 'Melastomataceae',
                'flowering'            => 'Novembro a Fevereiro',
                'typical_size'         => 'Pequeno a Médio (5 a 10 m)',
                'sidewalk_suitability' => 'Ótima para calçadas estreitas/médias e fiação urbana.',
                'ecological_benefits'  => 'Atrai polinizadores nativos e recupera solos pobres com rapidez.',
                'summary'              => 'Encanta por abrir flores brancas que mudam para rosa e depois roxo na mesma copa, criando um mosaico multicolorido.',
            ],
            [
                'keywords'             => ['paineira', 'ceiba speciosa'],
                'origin'               => 'Nativa do Brasil',
                'family'               => 'Malvaceae',
                'flowering'            => 'Fevereiro a Maio (outono)',
                'typical_size'         => 'Grande (15 a 25 m)',
                'sidewalk_suitability' => 'Exclusiva para grandes parques e áreas amplas (tronco espesso com acúleos).',
                'ecological_benefits'  => 'Árvore-chave para abrigar ninhos de aves urbanas, fornecer néctar a beija-flores e fibra natural (paina).',
                'summary'              => 'Gigante escultural da flora brasileira de tronco bojudo e floração rosa-espetacular no outono.',
            ],
            [
                'keywords'             => ['pitangueira', 'eugenia uniflora', 'pitanga'],
                'origin'               => 'Nativa do Brasil',
                'family'               => 'Myrtaceae',
                'flowering'            => 'Agosto a Novembro (frutos na primavera/verão)',
                'typical_size'         => 'Pequeno (4 a 8 m)',
                'sidewalk_suitability' => 'Excelente para calçadas estreitas, quintais e corredores ecológicos.',
                'ecological_benefits'  => 'Frutífera nativa de altíssimo valor para sabiás, sanhaços e bem-te-vis.',
                'summary'              => 'Frutífera brasileira aromática e de porte compacto, perfeita para aproximar a avifauna nativa dos bairros urbanos.',
            ],
            [
                'keywords'             => ['aroeira', 'schinus molle', 'schinus terebinthifolia'],
                'origin'               => 'Nativa do Brasil',
                'family'               => 'Anacardiaceae',
                'flowering'            => 'Setembro a Janeiro',
                'typical_size'         => 'Pequeno a Médio (5 a 10 m)',
                'sidewalk_suitability' => 'Boa para calçadas médias e áreas degradadas.',
                'ecological_benefits'  => 'Espécie pioneira rústica, melífera e com frutos (pimenta-rosa) muito procurados por pássaros.',
                'summary'              => 'Árvore nativa resiliente que se desenvolve bem em condições urbanas adversas, oferecendo abrigo e alimento contínuo à fauna.',
            ],
        ];
    }

    /**
     * Normaliza texto (minúsculas, sem acentos ou hífens) para pareamento confiável
     */
    private static function normalize(string $value): string
    {
        $v = mb_strtolower(trim($value));
        $map = [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', '-' => ' ',
        ];
        return trim((string) preg_replace('/\s+/', ' ', strtr($v, $map)));
    }
}
