<?php

namespace App\Repositories;

use App\Interfaces\ParticipantServiceInteface;
use App\Models\Branch;
use App\Models\Code;
use App\Models\PrizeBranch;
use App\Models\PrizeStockHistory;
use App\Models\Coupon;
use App\Models\Form;
use App\Models\InvalidParticipant;
use App\Models\MundialCoupon;
use App\Models\Participant;
use App\Models\ParticipantCoupon;
use App\Models\Prize;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Services\FileUploadService;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ParticipantService implements ParticipantServiceInteface
{
    private array $mayorista3000CiAllowlist = [];

    protected $defaultPriceEcoId;

    protected $defaultPriceRetId;

    public function __construct(
        private readonly ParticipantRepository $participantRepository
    ) {
        $this->defaultPriceEcoId = 'b0066606-a212-4614-a730-a77ea98af544'; // UUID para valor 0
        $this->defaultPriceRetId = '14212584-5ba8-4b1f-9e81-4338100fd10a'; // UUID para valor 0
    }

    private function getCacheStore(): ?string
    {
        return app()->environment('testing') ? null : 'file';
    }
    

    public function isLegalEntityName(?string $name): bool
    {
        $raw = trim((string) $name);
        if ($raw === '') {
            return false;
        }

        // Normalizar acentos y convertir a mayúsculas
        $normalized = strtr(mb_strtoupper($raw, 'UTF-8'), [
            'Á' => 'A', 'À' => 'A', 'Ä' => 'A', 'Â' => 'A',
            'É' => 'E', 'È' => 'E', 'Ë' => 'E', 'Ê' => 'E',
            'Í' => 'I', 'Ì' => 'I', 'Ï' => 'I', 'Î' => 'I',
            'Ó' => 'O', 'Ò' => 'O', 'Ö' => 'O', 'Ô' => 'O',
            'Ú' => 'U', 'Ù' => 'U', 'Ü' => 'U', 'Û' => 'U',
            'Ñ' => 'N',
        ]);
        $normalized = preg_replace('/\s+/', ' ', $normalized);

        // 1. Siglas societarias e institucionales (con o sin puntos/espacios)
        $suffixPatterns = [
            '/\bS\s*\.\s*R\s*\.\s*L\.?(?:\b|$)/',
            '/\bSRL\b/',
            '/\bS\s*\.\s*A\s*\.\s*M\.?(?:\b|$)/',
            '/\bSAM\b/',
            '/\bS\s*\.\s*A\s*\.\s*S\.?(?:\b|$)/',
            '/\bS\s*\.\s*A\.?(?:\b|$)/',
            '/(?:^|\s)SA$/',
            '/\bS\s*\.\s*C\s*\.\s*(?:S|A)\.?(?:\b|$)/',
            '/\bS\s*\.\s*C\.?(?:\b|$)/',
            '/\bS\s*\.\s*N\s*\.\s*C\.?(?:\b|$)/',
            '/\bS\s*\.\s*E\s*\.\s*M\.?(?:\b|$)/',
            '/\bE\s*\.\s*I\s*\.\s*R\s*\.\s*L\.?(?:\b|$)/',
            '/\bEIRL\b/',
            '/\bR\s*\.\s*L\.?(?:\b|$)/',
            '/(?:^|\s)RL$/',
            '/\bLTDA\.?(?:\b|$)/',
            '/\bLIMITADA\b/',
            '/\b(?:INC|CORP|LLC|LP|LLP|GMBH|SPA|SAS|SAC|EIRL)\.?(?:\b|$)/',
        ];

        foreach ($suffixPatterns as $pattern) {
            if (preg_match($pattern, $normalized)) {
                return true;
            }
        }

        // 2. Palabras clave de razón social, comercios, entidades y sector público
        $keywordPattern = '/\b(?:' . implode('|', [
            'SOCIEDAD ANONIMA',
            'SOCIEDAD DE RESPONSABILIDAD LIMITADA',
            'SOCIEDAD COLECTIVA',
            'SOCIEDAD EN COMANDITA',
            'SOCIEDAD CIVIL',
            'SOCIEDAD MIXTA',
            'EMPRESA',
            'EMPRESARIAL',
            'CORPORACION',
            'CONSORCIO',
            'HOLDING',
            'COMERCIALIZADORA',
            'IMPORTADORA',
            'EXPORTADORA',
            'DISTRIBUIDORA',
            'CONSTRUCTORA',
            'INMOBILIARIA',
            'CONSULTORA',
            'AUDITORA',
            'TRANSPORTADORA',
            'INDUSTRIA',
            'INDUSTRIAS',
            'MANUFACTURERA',
            'AGROPECUARIA',
            'GANADERA',
            'MINERA',
            'PETROLERA',
            'COOPERATIVA',
            'FUNDACION',
            'ASOCIACION',
            'ONG',
            'CAMARA DE COMERCIO',
            'CAMARA DE INDUSTRIA',
            'CAMARA NACIONAL',
            'CAMARA DEPARTAMENTAL',
            'SINDICATO',
            'FEDERACION',
            'CONFEDERACION',
            'CONGREGACION',
            'IGLESIA',
            'PARROQUIA',
            'UNIVERSIDAD',
            'INSTITUTO',
            'CLINICA',
            'HOSPITAL',
            'LABORATORIO',
            'FARMACIA',
            'FERRETERIA',
            'SUPERMERCADO',
            'RESTAURANTE',
            'HOTEL',
            'BANCO',
            'ENTIDAD FINANCIERA',
            'ASEGURADORA',
            'SEGUROS',
            'GOBIERNO AUTONOMO',
            'ALCALDIA',
            'GOBERNACION',
            'MINISTERIO',
            'VICEMINISTERIO',
            'SERVICIO DEPARTAMENTAL',
            'YPFB',
            'ENDE',
            'ENTEL',
            'COMIBOL',
            'ADUANA NACIONAL',
            'CAJA NACIONAL',
            'CAJA PETROLERA',
            'CAJA BANCARIA',
            'POLICIA BOLIVIANA',
            'FUERZAS ARMADAS',
            'EMBAJADA',
            'CONSULADO',
        ]) . ')\b/';

        return (bool) preg_match($keywordPattern, $normalized);
    }

    public function registerParticipant(array $data): array
    {
        \Log::info('data', ['data' => $data]);
        $ciNumber = $data['ci_number'];
        $name = $data['name'] ?? null;

        abort_if(
            $this->isLegalEntityName($name),
            400,
            'Las empresas o personas jurídicas no pueden participar en esta promoción.'
        );

        $checkInvalidParticipant = InvalidParticipant::where('ci_number', trim($ciNumber))->first();
        if ($checkInvalidParticipant) {
            $attemptAmount = (float) ($data['total_amount'] ?? 0);
            if ($attemptAmount <= 0 && ! empty($data['sale_items']) && is_array($data['sale_items'])) {
                $attemptAmount = (float) collect($data['sale_items'])->sum('amount');
            }

            if ($attemptAmount >= 1500) {
                try {
                    \Illuminate\Support\Facades\Mail::to([
                        'josuandroidg7@gmail.com',
                        'hernan@gooncomunicacion.com',
                    ])->send(new \App\Mail\InvalidParticipantAlertMail($data));
                } catch (\Throwable $e) {
                    Log::warning('No se pudo enviar alerta de participante inválido: '.$e->getMessage());
                }
            }

            abort(400, 'Este participante no puede participar de esta promoción.');
        }

        $participant = $this->participantRepository->findByCiNumber($ciNumber);
        DB::beginTransaction();
        try {
            if (! $participant) {
                $data['date'] = date('Y-m-d');
                $data['time'] = date('H:i:s');
                $participant = Participant::create($data);
            }
            $result = $this->generateCoupons(
                $participant,
                $ciNumber,
                $data['sale_type'],
                $data
            );
            DB::commit();

            return $result;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error creating participant', [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    
    public function getAllQuantityPrices($type)
    {
        $pricesArrayFinal = [];
        $prices = Coupon::where('type', $type)->where('actual_quantity', '>', 0)->get();
        abort_if(count($prices) == 0, 400, 'Los códigos de cupones se agotaron y ya no se pueden generar más, verifique con administración.');
        foreach ($prices as $price) {
            for ($i = 1; $i <= $price->actual_quantity; $i++) {
                $pricesArrayFinal[] = $price->id;
            }
        }

        return $pricesArrayFinal;
    }

    public function getPriceCoupon(&$getAllQuantityPrices, $businessUnit)
    {
        if (empty($getAllQuantityPrices)) {
            return $businessUnit == 'ECO' ? $this->defaultPriceEcoId : $this->defaultPriceRetId;
        }
        shuffle($getAllQuantityPrices);
        $k = array_rand($getAllQuantityPrices);
        $randomArray = $getAllQuantityPrices[$k];
        unset($getAllQuantityPrices[$k]);

        return $randomArray;
    }

    public function calculatePriceCoupon()
    {
        $percentage = \Func::randomProbability(config('services.dismac.percentage_win'));
        if ($percentage) {
            return Coupon::where('status', 'unused')->inRandomOrder()->first() ?? null;
        }

        return null;
    }

    public function generateCoupons(
        $participant,
        $ciNumber,
        $saleType,
        $data
    ) {
        [$actualCoupons, $amountSale, $totalAmount] = [0, 0, 0];
        $validCoupons = [];
        $participationsQuantity = 0;
        $sphere = null;
        $alreadyParticipatedToday = false;
        $businessUnit = strtoupper((string) ($data['business_unit'] ?? ''));

        $this->createSale(
            $participant,
            $saleType,
            $data,
            $amountSale,
            $actualCoupons,
            $totalAmount,
            $validCoupons,
            $participationsQuantity,
            $sphere,
            $alreadyParticipatedToday
        );

        $isEcommerce = $businessUnit === 'ECO';

        if ($alreadyParticipatedToday) {
            $messagePromotion = 'Ya registró una participación el día de hoy. El límite es de una participación por día por cédula de identidad.';
        } elseif ($participationsQuantity > 0 && $sphere) {
            $messagePromotion = $isEcommerce
                ? sprintf(
                    '¡FELICIDADES! Te toca una Esfera %s del ÁRBOL REGALÓN. Gracias a tu compra participas en la promoción navideña de Dismac. Abre tu esfera virtual y descubre tu premio.',
                    $sphere['color']
                )
                : sprintf(
                    '¡FELICIDADES! Te toca una Esfera %s del ÁRBOL REGALÓN. Acércate al punto de canje físico (POS) en sucursal con tu factura y carnet para reclamar tu premio.',
                    $sphere['color']
                );
        } else {
            $messagePromotion = '¡Gracias por su participación! El monto mínimo de compra para participar es de Bs. 1.500.';
        }

        return [
            'generate_participant_code' => $participant->id,
            'participant_link' => 'https://www.dismac.com.bo/arbol-regalon.html',
            'participant_name' => $participant->name,
            'participant_email' => $participant->email,
            'participant_ci' => $participant->ci_number,
            'total_attempts' => $participationsQuantity,
            'sphere_color' => $sphere['color'] ?? null,
            'sphere_tier' => $sphere['tier'] ?? null,
            'is_ecommerce' => $isEcommerce,
            'message_promotion' => $messagePromotion,
        ];
    }

    /**
     * Determina la esfera y los valores de premio permitidos según el monto total de la compra.
     * - Roja (T1): Bs. 1.500 a 2.999 -> vales de Bs. 50 y 100
     * - Plateada (T2): Bs. 3.000 a 5.499 -> vales de Bs. 100, 200 y 500
     * - Dorada (T3): Desde Bs. 5.500 -> vales de Bs. 200 a 10.000
     */
    public function getSphereByAmount(float $amount): ?array
    {
        if ($amount < 1500) {
            return null;
        }

        if ($amount < 3000) {
            return [
                'color' => 'Roja',
                'tier' => 'T1',
                'min_prize' => 50,
                'max_prize' => 100,
                'allowed_values' => [50, 100],
            ];
        }

        if ($amount < 5500) {
            return [
                'color' => 'Plateada',
                'tier' => 'T2',
                'min_prize' => 100,
                'max_prize' => 500,
                'allowed_values' => [100, 200, 500],
            ];
        }

        return [
            'color' => 'Dorada',
            'tier' => 'T3',
            'min_prize' => 200,
            'max_prize' => 10000,
            'allowed_values' => null,
        ];
    }

    public function hasParticipatedToday(string $ciNumber): bool
    {
        return Form::where('ci_number', trim($ciNumber))
            ->where('status', '!=', 'invalidated')
            ->whereDate('created_at', Carbon::today())
            ->exists();
    }

    public function createSale(
        $participant,
        $saleType,
        $data,
        &$amountSale,
        &$actualCoupons,
        &$totalAmount,
        &$validCoupons,
        &$participationsQuantity,
        &$sphere = null,
        &$alreadyParticipatedToday = false
    ) {
        $saleData = [
            'participant_id' => $participant->id,
            'name' => $data['name'],
            'city_agency' => $data['city_agency'],
            'sale_date' => $data['sale_date'],
            'control_code' => $data['control_code'],
            'business_unit' => $data['business_unit'],
            'quantity_items' => count($data['sale_items']),
            'total_amount' => $data['total_amount'],
            'invoice_url' => $data['invoice_url'] ?? null,
            'invoice_number' => $data['invoice_number'] ?? null,
            'sale_type' => $saleType,
        ];
        $businessUnit = strtoupper((string) $data['business_unit']);
        $sale = Sale::create($saleData);

        $saleItemsData = array_map(function ($item) {
            if (! isset($item['category']) && isset($item['code_category'])) {
                $item['category'] = $item['code_category'];
            }

            return $item;
        }, $data['sale_items']);

        $sale->sale_items()->createMany($saleItemsData);

        $totalAmount = (float) ($data['total_amount'] ?? 0);
        if ($totalAmount <= 0) {
            $totalAmount = (float) $sale->sale_items()->sum('amount');
        }
        $amountSale = $totalAmount;
        $participationsQuantity = 0;
        $alreadyParticipatedToday = false;

        $sphere = $this->getSphereByAmount($totalAmount);
        if (! $sphere) {
            return $sale;
        }

        $firstItem = $sale->sale_items()->first();

        $form = Form::create([
            'participant_id' => $participant->id,
            'name' => $data['name'],
            'ci_number' => $data['ci_number'],
            'cellphone' => $data['cellphone'],
            'code' => null,
            'invoice_url' => $data['invoice_url'] ?? null,
            'city' => $data['city'],
            'status' => 'registered',
            'control_code' => $data['control_code'],
            'business_unit' => $data['business_unit'],
            'sphere_color' => $sphere['color'],
            'sphere_tier' => $sphere['tier'],
            'sale_id' => $sale->id,
            'sale_item_id' => $firstItem?->id,
            'branch_id' => null,
            'prize_id' => null,
            'user_id' => null,
            'type' => 'dismac',
        ]);

        $participationsQuantity = 1;
        $validCoupons[] = [
            'participant_id' => $participant->id,
            'form_id' => $form->id,
            'sale_id' => $sale->id,
            'code' => null,
            'status' => $form->status,
            'control_code' => $data['control_code'],
            'sphere_color' => $sphere['color'],
            'sphere_tier' => $sphere['tier'],
        ];

        return $sale;
    }

    /**
     * Obtiene el monto unitario asociado a un formulario a partir de su ítem de venta o de la venta.
     */
    public function getUnitAmountForForm(Form $form): ?float
    {
        $item = $form->relationLoaded('sale_item') ? $form->sale_item : null;

        if (! $item && ! empty($form->sale_item_id)) {
            $item = SaleItem::find($form->sale_item_id);
        }

        if ($item) {
            $qty = max(1, (int) ($item->quantity ?: 1));

            return (float) $item->amount / $qty;
        }

        if (! empty($form->sale_id)) {
            $sale = $form->relationLoaded('sale') ? $form->sale : null;
            if (! $sale) {
                $sale = Sale::with('valid_sale_items')->find($form->sale_id);
            }
            if ($sale && $sale->valid_sale_items && $sale->valid_sale_items->isNotEmpty()) {
                $item = $sale->valid_sale_items->sortByDesc(function ($i) {
                    $qty = max(1, (int) ($i->quantity ?: 1));

                    return (float) $i->amount / $qty;
                })->first();

                if ($item) {
                    $qty = max(1, (int) ($item->quantity ?: 1));

                    return (float) $item->amount / $qty;
                }
            }
        }

        return null;
    }

    /**
     * Determina los valores de premio permitidos para un formulario según su esfera o monto de compra.
     * - Roja (T1): [50, 100]
     * - Plateada (T2): [100, 200, 500]
     * - Dorada (T3): rango 200 a 10000
     */
    public function getAllowedPrizeValuesForForm(Form $form): array
    {
        $sphere = $this->resolveSphereForForm($form);

        if (strtoupper((string) $form->business_unit) === 'ECO' && ! config('services.dismac.eco_allow_high_prizes', false)) {
            return ($sphere['tier'] ?? null) === 'T1' ? [0, 50, 100] : [0];
        }

        if ($sphere) {
            return $sphere['allowed_values'] !== null
                ? $sphere['allowed_values']
                : [200, 250, 300, 500, 1000, 2000, 3000, 5000, 10000];
        }

        // Si no tiene esfera definida (ej. mercado informal o legado), todos los premios disponibles
        return [50, 100, 200, 250, 500, 1000, 2000, 3000, 5000, 10000];
    }

    public function resolveSphereForForm(?Form $form): ?array
    {
        if (! $form) {
            return null;
        }

        if ($form->sphere_tier === 'T1' || $form->sphere_color === 'Roja') {
            return $this->getSphereByAmount(1500);
        }

        if ($form->sphere_tier === 'T2' || $form->sphere_color === 'Plateada') {
            return $this->getSphereByAmount(3000);
        }

        if ($form->sphere_tier === 'T3' || $form->sphere_color === 'Dorada') {
            return $this->getSphereByAmount(5500);
        }

        $saleAmount = $form->sale?->total_amount;
        if ($saleAmount !== null) {
            return $this->getSphereByAmount((float) $saleAmount);
        }

        return null;
    }

    private function applySpherePrizeFilter($query, ?array $sphere): void
    {
        if (! $sphere) {
            return;
        }

        $query->where(function ($q) use ($sphere) {
            if ($sphere['allowed_values'] !== null) {
                $q->whereIn('amount', $sphere['allowed_values']);
            } else {
                $q->whereBetween('amount', [$sphere['min_prize'], $sphere['max_prize']]);
            }

            // Cupón de Ahorro 5% y Cupón de Ahorro 5% + Regalo Dismac (amount = 0) aplican a todas las esferas (T1, T2 y T3)
            $q->orWhere('amount', 0);
        });
    }

    /**
     * Selecciona un vale monetario ponderado según la esfera (independiente de la cantidad de stock).
     */
    private function pickWeightedMonetaryPrize($monetaryPrizes, ?string $tier): ?Prize
    {
        if ($monetaryPrizes->isEmpty()) {
            return null;
        }

        $tierWeights = [
            'T1' => [50 => 90, 100 => 10],
            'T2' => [100 => 85, 200 => 10, 500 => 5],
            'T3' => [200 => 60, 500 => 35, 1000 => 5, 2000 => 2, 5000 => 1, 10000 => 1],
        ];

        $weightsMap = $tierWeights[$tier] ?? [];
        $weighted = [];
        $totalWeight = 0;

        foreach ($monetaryPrizes as $pb) {
            if (! $pb->prize) {
                continue;
            }
            $amountKey = (int) round((float) $pb->prize->amount);
            $weight = max(1, (int) ($weightsMap[$amountKey] ?? 1));
            $totalWeight += $weight;
            $weighted[] = ['prize' => $pb->prize, 'cumulative' => $totalWeight];
        }

        if ($totalWeight <= 0) {
            return $monetaryPrizes->shuffle()->first()?->prize;
        }

        $roll = mt_rand(1, $totalWeight);
        foreach ($weighted as $entry) {
            if ($roll <= $entry['cumulative']) {
                return $entry['prize'];
            }
        }

        return $weighted[0]['prize'] ?? null;
    }

    public function hasEcommerceStockForForm(Form $form): bool
    {
        $branch = Branch::where('channel', 'ECOMMERCE')->first();
        if (! $branch) {
            return false;
        }

        if (! PrizeBranch::where('branch_id', $branch->id)->exists()) {
            return true;
        }

        $sphere = $this->resolveSphereForForm($form);
        $allowHighPrizes = (bool) config('services.dismac.eco_allow_high_prizes', false);

        return PrizeBranch::where('branch_id', $branch->id)
            ->where('stock', '>', 0)
            ->whereHas('prize', function ($query) use ($sphere, $allowHighPrizes) {
                $query->where('active', 1);
                $this->applySpherePrizeFilter($query, $sphere);

                if (! $allowHighPrizes) {
                    $allowedEcoAmounts = ($sphere['tier'] ?? null) === 'T1' ? [0, 50, 100] : [0];
                    $query->whereIn('amount', $allowedEcoAmounts);
                }
            })
            ->exists();
    }

    /**
     * Selecciona un premio aleatorio con stock disponible en el canal ECOMMERCE
     * y realiza el descuento automático, respetando los montos de premio permitidos según la esfera.
     */
    public function assignRandomEcommercePrize(string $formId): array
    {
        $branch = Branch::where('channel', 'ECOMMERCE')->first();
        if (! $branch) {
            return ['branch_id' => null, 'prize_id' => null];
        }

        $form = Form::with('sale')->find($formId);
        $sphere = $this->resolveSphereForForm($form);

        $allowHighPrizes = (bool) config('services.dismac.eco_allow_high_prizes', false);

        // Buscamos todos los premios activos que tengan stock > 0 en esta sucursal y monto permitido
        $availablePrizeBranches = PrizeBranch::with('prize')
            ->where('branch_id', $branch->id)
            ->where('stock', '>', 0)
            ->whereHas('prize', function ($query) use ($sphere, $allowHighPrizes) {
                $query->where('active', 1);
                $this->applySpherePrizeFilter($query, $sphere);

                if (! $allowHighPrizes) {
                    $allowedEcoAmounts = ($sphere['tier'] ?? null) === 'T1' ? [0, 50, 100] : [0];
                    $query->whereIn('amount', $allowedEcoAmounts);
                }
            })
            ->lockForUpdate()
            ->get();

        if ($availablePrizeBranches->isEmpty()) {
            return ['branch_id' => $branch->id, 'prize_id' => null];
        }

        // Separar cupones 5% (amount = 0) de vales monetarios (amount > 0):
        // Si ambos tienen stock, los cupones 5% tienen 60% de probabilidad y los monetarios 40%.
        $couponPrizes = $availablePrizeBranches->filter(fn ($pb) => (float) ($pb->prize?->amount ?? 0) == 0.0)->values();
        $monetaryPrizes = $availablePrizeBranches->filter(fn ($pb) => (float) ($pb->prize?->amount ?? 0) > 0.0)->values();

        if ($couponPrizes->isNotEmpty() && $monetaryPrizes->isNotEmpty()) {
            $useCoupons = mt_rand(1, 100) <= 60;
        } else {
            $useCoupons = $couponPrizes->isNotEmpty();
        }

        $randomPrize = $useCoupons
            ? $couponPrizes->shuffle()->first()?->prize
            : $this->pickWeightedMonetaryPrize($monetaryPrizes, $sphere['tier'] ?? null);

        if (! $randomPrize) {
            return ['branch_id' => $branch->id, 'prize_id' => null];
        }

        // Generamos el movimiento de stock (resta de 1)
        PrizeStockHistory::create([
            'prize_id' => $randomPrize->id,
            'branch_id' => $branch->id,
            'quantity' => -1,
            'type' => 'subtraction',
            'form_id' => $formId,
            'description' => 'Asignación automática ECOMMERCE por registro de participación',
        ]);

        return [
            'branch_id' => $branch->id,
            'prize_id' => $randomPrize->id,
        ];
    }

    /**
     * Selecciona un premio aleatorio con stock disponible según el tipo de formulario
     * (dismac -> ECOMMERCE, informal-market -> MAYORISTA) y realiza el descuento automático.
     * Aplica la regla de premios permitidos según el monto unitario del producto.
     */
    public function assignRandomPrizeByForm(Form $form): array
    {
        if (! empty($form->prize_id)) {
            $form->loadMissing(['prize', 'assignedCode']);

            return [
                'success' => true,
                'branch_id' => $form->branch_id,
                'prize_id' => $form->prize_id,
                'code_id' => $form->code_id,
                'prize' => $form->prize,
                'assigned_code' => $form->assignedCode,
                'already_assigned' => true,
            ];
        }

        if (strtoupper((string) $form->business_unit) === 'ECO') {
            $allocation = $this->assignRandomEcommercePrize($form->id);
            if (empty($allocation['prize_id'])) {
                return [
                    'success' => false,
                    'message' => 'No hay stock disponible.',
                    'branch_id' => $allocation['branch_id'],
                    'prize_id' => null,
                    'code_id' => null,
                ];
            }

            $prize = Prize::find($allocation['prize_id']);

            return [
                'success' => true,
                'branch_id' => $allocation['branch_id'],
                'prize_id' => $allocation['prize_id'],
                'code_id' => null,
                'prize' => $prize,
                'assigned_code' => null,
            ];
        }

        $channel = ($form->type === 'informal-market') ? 'MAYORISTA' : 'ECOMMERCE';
        $branch = Branch::where('channel', $channel)->first();

        if (! $branch) {
            return [
                'success' => false,
                'message' => 'No hay stock disponible.',
                'branch_id' => null,
                'prize_id' => null,
                'code_id' => null,
            ];
        }

        $allowedValues = $this->getAllowedPrizeValuesForForm($form);

        if ($form->type === 'dismac') {
            // Para Dismac, el stock y el premio provienen directamente de los cupones disponibles en la tabla 'codes'
            $availableCode = Code::with('prize')
                ->where('is_used', false)
                ->where('status', 'available')
                ->whereNotNull('prize_id')
                ->whereIn('value', $allowedValues)
                ->inRandomOrder()
                ->lockForUpdate()
                ->first();

            if (! $availableCode) {
                return [
                    'success' => false,
                    'message' => 'No hay stock disponible.',
                    'branch_id' => $branch->id,
                    'prize_id' => null,
                    'code_id' => null,
                ];
            }

            // Blindaje de seguridad: Garantizar que el premio asociado corresponda exactamente al valor monetario del cupón
            $correctPrize = Prize::where('amount', $availableCode->value)->first();
            if ($correctPrize && ($availableCode->prize_id !== $correctPrize->id || ! $availableCode->prize)) {
                $availableCode->prize_id = $correctPrize->id;
                $availableCode->save();
                $availableCode->setRelation('prize', $correctPrize);
            }

            if (! $availableCode->prize) {
                return [
                    'success' => false,
                    'message' => 'No hay stock disponible.',
                    'branch_id' => $branch->id,
                    'prize_id' => null,
                    'code_id' => null,
                ];
            }

            // Marcar el cupón de la tabla codes como utilizado
            $availableCode->update([
                'is_used' => true,
                'status' => 'used',
                'used_at' => now(),
                'form_id' => $form->id,
            ]);

            // Generar movimiento de stock en prize_stock_history para auditoría y sincronización de prize_branch
            PrizeStockHistory::create([
                'prize_id' => $availableCode->prize_id,
                'branch_id' => $branch->id,
                'quantity' => -1,
                'type' => 'subtraction',
                'form_id' => $form->id,
                'description' => "Asignación automática {$branch->channel} al marcar como utilizado (Cupón: {$availableCode->code})",
            ]);

            return [
                'success' => true,
                'branch_id' => $branch->id,
                'prize_id' => $availableCode->prize_id,
                'code_id' => $availableCode->id,
                'prize' => $availableCode->prize,
                'assigned_code' => $availableCode,
            ];
        }

        // Para mercado informal (MAYORISTA), se mantiene la lógica de stock de PrizeBranch
        $availablePrizeBranches = PrizeBranch::with('prize')
            ->where('branch_id', $branch->id)
            ->where('stock', '>', 0)
            ->whereHas('prize', function ($query) use ($allowedValues) {
                $query->where('active', 1)
                    ->whereIn('amount', $allowedValues);
            })
            ->lockForUpdate()
            ->get();

        if ($availablePrizeBranches->isEmpty()) {
            return [
                'success' => false,
                'message' => 'No hay stock disponible.',
                'branch_id' => $branch->id,
                'prize_id' => null,
                'code_id' => null,
            ];
        }

        $randomPrizeBranch = $availablePrizeBranches->shuffle()->first();
        $randomPrize = $randomPrizeBranch?->prize;

        if (! $randomPrize) {
            return [
                'success' => false,
                'message' => 'No hay stock disponible.',
                'branch_id' => $branch->id,
                'prize_id' => null,
                'code_id' => null,
            ];
        }

        // Generamos el movimiento de stock (resta de 1)
        PrizeStockHistory::create([
            'prize_id' => $randomPrize->id,
            'branch_id' => $branch->id,
            'quantity' => -1,
            'type' => 'subtraction',
            'form_id' => $form->id,
            'description' => "Asignación automática {$branch->channel} al marcar como utilizado",
        ]);

        return [
            'success' => true,
            'branch_id' => $branch->id,
            'prize_id' => $randomPrize->id,
            'code_id' => null,
            'prize' => $randomPrize,
            'assigned_code' => null,
        ];
    }

    /**
     * Da formato a un formulario para respuesta API, adjuntando cupón y fecha de vencimiento si corresponde a Dismac.
     */
    public function formatFormData(Form $form): array
    {
        $data = $form->toArray();
        $isEcommerce = strtoupper((string) $form->business_unit) === 'ECO';
        $data['is_ecommerce'] = $isEcommerce;
        $data['can_pop_balloon'] = $isEcommerce && $form->status === 'registered';
        $data['needs_pickup_branch'] = $isEcommerce
            && $form->status === 'used'
            && ! empty($form->prize_id)
            && empty($form->pickup_branch_id);

        if ($form->type === 'dismac' && $form->assignedCode) {
            $codeModel = $form->assignedCode;
            $formattedExp = $codeModel->expiration_date ? $codeModel->expiration_date->format('Y-m-d H:i:s') : null;

            $data['code'] = $codeModel->code;
            $data['expiration_date'] = $formattedExp;
            $data['assigned_code'] = [
                'id' => $codeModel->id,
                'code' => $codeModel->code,
                'product_code' => $codeModel->product_code,
                'value' => (float) $codeModel->value,
                'expiration_date' => $formattedExp,
                'days_valid' => $codeModel->days_valid,
            ];
        } else {
            $data['assigned_code'] = null;
            $data['expiration_date'] = null;
        }

        return $data;
    }

    /**
     * Valida y consulta los intentos disponibles asociados a un código (code o control_code).
     */
    public function checkCodeAttempts(string $code): array
    {
        $code = trim($code);
        if ($code === '') {
            return [
                'success' => false,
                'status_code' => 400,
                'message' => 'El código proporcionado no es válido.',
                'errors' => ['Debe enviar un código válido.'],
                'data' => (object) [],
            ];
        }

        // Buscar coincidencias directas por control_code o code
        $matchedForms = Form::where(function ($query) use ($code) {
            $query->where('control_code', $code)
                  ->orWhere('code', $code);
        })->get();

        if ($matchedForms->isEmpty()) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => 'El código de control de la factura no es válido para participar. Verifica que tu compra cumpla con los requisitos de Dismac Navidad y vuelve a intentarlo.',
                'errors' => ['No se encontró ningún formulario asociado al código proporcionado.'],
                'data' => (object) [],
            ];
        }

        // Si alguna coincidencia posee control_code (compra Dismac con múltiples productos),
        // agrupamos por ese control_code para obtener todos los intentos de dicha compra.
        $controlCode = $matchedForms->first(fn ($f) => ! empty($f->control_code))?->control_code;

        if (! empty($controlCode)) {
            $allForms = Form::with(['prize', 'branch', 'pickupBranch', 'sale', 'assignedCode'])
                ->where('control_code', $controlCode)
                ->orderBy('created_at', 'asc')
                ->get();
        } else {
            $allForms = Form::with(['prize', 'branch', 'pickupBranch', 'sale', 'assignedCode'])
                ->where('code', $code)
                ->orderBy('created_at', 'asc')
                ->get();
        }

        // Filtrar formularios según estado
        $registeredForms = $allForms->where('status', 'registered')->values();
        $usedForms = $allForms->whereIn('status', ['used', 'delivered'])->values();
        $lastForm = $registeredForms->first();

        $formattedLastForm = $lastForm ? $this->formatFormData($lastForm) : null;
        $formattedRegisteredForms = $registeredForms->map(fn ($f) => $this->formatFormData($f))->values();
        $formattedUsedForms = $usedForms->map(function ($f) {
            $formatted = $this->formatFormData($f);
            // Ambos estados (used y delivered) se visualizan en el frontend como utilizados
            $formatted['status'] = 'used';

            return $formatted;
        })->values();

        if (! $lastForm) {
            return [
                'success' => false,
                'status_code' => 400,
                'message' => 'El código ya no cuenta con intentos disponibles o está en estado de validación.',
                'errors' => ['Todos los intentos han sido utilizados o no se encuentran activos.'],
                'data' => [
                    'last_form' => null,
                    'registered_count' => 0,
                    'registered_forms' => [],
                    'used_count' => $formattedUsedForms->count(),
                    'used_forms' => $formattedUsedForms,
                ],
            ];
        }

        if (strtoupper((string) $lastForm->business_unit) === 'ECO' && ! $this->hasEcommerceStockForForm($lastForm)) {
            return [
                'success' => false,
                'status_code' => 400,
                'message' => 'No hay stock disponible para Ecommerce en este momento.',
                'errors' => ['Ya no hay premios disponibles en stock para Ecommerce.'],
                'data' => [
                    'last_form' => null,
                    'registered_count' => 0,
                    'registered_forms' => [],
                    'used_count' => $formattedUsedForms->count(),
                    'used_forms' => $formattedUsedForms,
                ],
            ];
        }

        return [
            'success' => true,
            'status_code' => 200,
            'message' => 'El código se validó con éxito.',
            'data' => [
                'last_form' => $formattedLastForm,
                'registered_count' => $formattedRegisteredForms->count(),
                'registered_forms' => $formattedRegisteredForms,
                'used_count' => $formattedUsedForms->count(),
                'used_forms' => $formattedUsedForms,
            ],
        ];
    }

    /**
     * Marca un formulario como utilizado, asignando el premio aleatorio correspondiente y descontando stock.
     */
    public function markFormAsUsed(string $formId, ?string $controlCode = null): array
    {
        DB::beginTransaction();
        try {
            $form = Form::where('id', $formId)->lockForUpdate()->first();

            if (! $form) {
                DB::rollBack();

                return [
                    'success' => false,
                    'status_code' => 404,
                    'message' => 'Formulario no encontrado.',
                    'errors' => ['No se encontró ningún registro con el identificador UUID proporcionado.'],
                    'data' => (object) [],
                ];
            }

            if ($form->status === 'used') {
                DB::rollBack();

                return [
                    'success' => false,
                    'status_code' => 400,
                    'message' => 'El formulario ya ha sido utilizado.',
                    'errors' => ['Este intento ya fue utilizado previamente.'],
                    'data' => [
                        'id' => $form->id,
                        'status' => $form->status,
                    ],
                ];
            }

            if ($form->status !== 'registered') {
                DB::rollBack();

                return [
                    'success' => false,
                    'status_code' => 400,
                    'message' => 'Estado de formulario no válido.',
                    'errors' => ["No se puede marcar como utilizado un formulario con estado '{$form->status}'."],
                    'data' => [
                        'id' => $form->id,
                        'status' => $form->status,
                    ],
                ];
            }

            if (! empty($controlCode) && ! empty($form->control_code) && $form->control_code !== $controlCode) {
                DB::rollBack();

                return [
                    'success' => false,
                    'status_code' => 400,
                    'message' => 'El código de control no coincide.',
                    'errors' => ['El código de control enviado no coincide con el formulario.'],
                    'data' => (object) [],
                ];
            }

            $prizeAllocation = $this->assignRandomPrizeByForm($form);

            if (! ($prizeAllocation['success'] ?? false)) {
                DB::rollBack();

                return [
                    'success' => false,
                    'status_code' => 400,
                    'message' => $prizeAllocation['message'] ?? 'No hay stock disponible.',
                    'errors' => [$prizeAllocation['message'] ?? 'No hay stock disponible.'],
                    'data' => (object) [],
                ];
            }

            $form->update([
                'branch_id' => $prizeAllocation['branch_id'],
                'prize_id' => $prizeAllocation['prize_id'],
                'code_id' => $prizeAllocation['code_id'] ?? null,
                'status' => 'used',
                'is_scratched' => 1,
            ]);

            DB::commit();

            $freshForm = $form->fresh(['prize', 'branch', 'pickupBranch', 'sale', 'assignedCode', 'sale_item']);

            return [
                'success' => true,
                'status_code' => 200,
                'message' => 'Formulario marcado como utilizado con éxito.',
                'data' => $this->formatFormData($freshForm),
            ];
        } catch (\Exception $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            throw $e;
        }
    }

    /**
     * Registra un participante y formulario para el canal de Mercado Informal.
     */
    public function registerInformalMarketForm(array $data): Form
    {
        $name = trim((string) $data['name']);
        $cellphone = trim((string) $data['cellphone']);
        $ciNumber = trim((string) ($data['ci_number'] ?? $data['document_number'] ?? ''));
        $city = trim((string) $data['city']);
        $base64File = (string) $data['file'];

        // Subir archivo optimizado
        $uploadResult = FileUploadService::uploadOptimizedBase64($base64File, 'invoices/informal');

        // Generar código único de 6 caracteres alfanumérico
        $code = \Func::generateCode('App\Models\Form', 'code', 6);

        // Buscar o crear participante
        $participant = Participant::where('ci_number', $ciNumber)->first();
        if (! $participant) {
            $participant = Participant::create([
                'name' => $name,
                'ci_number' => $ciNumber,
                'cellphone' => $cellphone,
                'city' => $city,
                'document_type' => 'CI',
                'status' => 'registered',
                'date' => date('Y-m-d'),
                'time' => date('H:i:s'),
            ]);
        }

        // Crear formulario en estado pending para que el admin pueda validarlo con el botón "Validar"
        return Form::create([
            'name' => $name,
            'ci_number' => $ciNumber,
            'cellphone' => $cellphone,
            'city' => $city,
            'code' => $code,
            'status' => 'pending',
            'type' => 'informal-market',
            'business_unit' => 'MERCADO INFORMAL',
            'invoice_image' => $uploadResult['path'],
            'invoice_url' => $uploadResult['url'],
            'participant_id' => $participant->id,
            'branch_id' => null,
            'prize_id' => null,
            'user_id' => null,
        ]);
    }

    public function findByCiNumber($ciNumber)
    {
        $ciNumber = trim($ciNumber);

        $participant = Participant::with([
            'forms.sale',
        ])->where('ci_number', $ciNumber)->first();

        if (! $participant) {
            $formItem = Form::where('ci_number', $ciNumber)->first();
            if ($formItem) {
                $participant = Participant::create([
                    'name' => $formItem->name,
                    'ci_number' => $formItem->ci_number,
                    'cellphone' => $formItem->cellphone,
                    'city' => $formItem->city,
                    'status' => 'registered',
                    'date' => date('Y-m-d'),
                    'time' => date('H:i:s'),
                ]);
                Form::where('ci_number', $ciNumber)
                    ->whereNull('participant_id')
                    ->update(['participant_id' => $participant->id]);

                $participant->load('forms.sale');
            }
        }

        abort_if(! $participant, 400, 'El participante no se encuentra registrado.');

        Form::where('ci_number', $ciNumber)
            ->whereNull('participant_id')
            ->update(['participant_id' => $participant->id]);

        $totalAttempts = Form::where(function ($query) use ($participant, $ciNumber) {
            $query->where('ci_number', $ciNumber);
            if ($participant) {
                $query->orWhere('participant_id', $participant->id);
            }
        })
        ->where('status', 'registered')
        ->count();

        $latestRegisteredForm = Form::where(function ($query) use ($participant, $ciNumber) {
            $query->where('ci_number', $ciNumber);
            if ($participant) {
                $query->orWhere('participant_id', $participant->id);
            }
        })
        ->where('status', 'registered')
        ->latest('created_at')
        ->first();

        $isEcommerce = $latestRegisteredForm
            ? strtoupper((string) $latestRegisteredForm->business_unit) === 'ECO'
            : false;

        $sphereColor = $latestRegisteredForm?->sphere_color;
        $sphereTier = $latestRegisteredForm?->sphere_tier;

        if ($isEcommerce && $latestRegisteredForm && ! $this->hasEcommerceStockForForm($latestRegisteredForm)) {
            $totalAttempts = 0;
            $messagePromotion = 'No hay stock disponible para Ecommerce en este momento.';
        } elseif ($totalAttempts > 0 && $sphereColor) {
            $messagePromotion = $isEcommerce
                ? sprintf(
                    '¡FELICIDADES! Te toca una Esfera %s del ÁRBOL REGALÓN. Gracias a tu compra participas en la promoción navideña de Dismac. Abre tu esfera virtual y descubre tu premio.',
                    $sphereColor
                )
                : sprintf(
                    '¡FELICIDADES! Te toca una Esfera %s del ÁRBOL REGALÓN. Acércate al punto de canje físico (POS) en sucursal con tu factura y carnet para reclamar tu premio.',
                    $sphereColor
                );
        } elseif ($totalAttempts > 0) {
            $messagePromotion = sprintf('¡Felicidades! Usted cuenta con %s intento(s) disponible(s) en la promoción Dismac Navidad.', $totalAttempts);
        } else {
            $messagePromotion = 'No cuenta con intentos disponibles en este momento.';
        }

        return [
            'generate_participant_code' => $participant->id,
            'participant_link' => 'https://www.dismac.com.bo/arbol-regalon.html',
            'participant_name' => $participant->name,
            'participant_email' => $participant->email,
            'participant_ci' => $participant->ci_number,
            'total_attempts' => $totalAttempts,
            'sphere_color' => $sphereColor,
            'sphere_tier' => $sphereTier,
            'is_ecommerce' => $isEcommerce,
            'message_promotion' => $messagePromotion,
        ];
    }

    public function getPrices()
    {
        return Prize::where('active', 1)->get();
    }

    /**
     * Lista las sucursales físicas (RETAIL) cacheadas, con filtro opcional por ciudad.
     */
    public function getBranches(?string $city = null): array
    {
        $branches = Cache::store($this->getCacheStore())->remember('api_retail_branches', 3600, function () {
            return Branch::where('channel', 'RETAIL')
                ->orderBy('city')
                ->orderBy('name')
                ->get(['id', 'name', 'city', 'channel', 'address', 'schedule'])
                ->toArray();
        });

        if (! empty($city)) {
            $needle = mb_strtolower(trim($city));
            $branches = array_values(array_filter(
                $branches,
                fn (array $b) => mb_strtolower((string) ($b['city'] ?? '')) === $needle
            ));
        }

        return $branches;
    }

    /**
     * Permite al ganador Ecommerce seleccionar la sucursal física donde recogerá su premio.
     */
    public function selectPickupBranch(string $formId, string $branchId, ?string $controlCode = null): array
    {
        $form = Form::find($formId);

        if (! $form) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => 'Formulario no encontrado.',
                'errors' => ['No se encontró ningún registro con el identificador proporcionado.'],
                'data' => (object) [],
            ];
        }

        if (strtoupper((string) $form->business_unit) !== 'ECO') {
            return [
                'success' => false,
                'status_code' => 400,
                'message' => 'Solo los ganadores de Ecommerce pueden seleccionar sucursal de recojo.',
                'errors' => ['Este formulario no pertenece al canal Ecommerce (ECO).'],
                'data' => (object) [],
            ];
        }

        if ($form->status === 'invalidated') {
            return [
                'success' => false,
                'status_code' => 400,
                'message' => 'El formulario se encuentra invalidado.',
                'errors' => ['No se puede asignar sucursal a un formulario invalidado.'],
                'data' => (object) [],
            ];
        }

        if ($form->status === 'delivered') {
            return [
                'success' => false,
                'status_code' => 400,
                'message' => 'El premio ya fue entregado.',
                'errors' => ['No se puede cambiar la sucursal de un premio ya entregado.'],
                'data' => (object) [],
            ];
        }

        if (empty($form->prize_id)) {
            return [
                'success' => false,
                'status_code' => 400,
                'message' => 'El formulario aún no tiene un premio asignado.',
                'errors' => ['Debe contar con un premio asignado antes de elegir sucursal de recojo.'],
                'data' => (object) [],
            ];
        }

        if (! empty($controlCode) && ! empty($form->control_code) && $form->control_code !== $controlCode) {
            return [
                'success' => false,
                'status_code' => 400,
                'message' => 'El código de control no coincide.',
                'errors' => ['El código de control enviado no coincide con el formulario.'],
                'data' => (object) [],
            ];
        }

        $branch = Branch::find($branchId);
        if (! $branch) {
            return [
                'success' => false,
                'status_code' => 404,
                'message' => 'Sucursal no encontrada.',
                'errors' => ['La sucursal seleccionada no existe.'],
                'data' => (object) [],
            ];
        }

        $form->update([
            'pickup_branch_id' => $branch->id,
        ]);

        $freshForm = $form->fresh(['prize', 'branch', 'pickupBranch', 'sale', 'assignedCode', 'sale_item']);

        return [
            'success' => true,
            'status_code' => 200,
            'message' => 'Sucursal de recojo seleccionada con éxito.',
            'data' => $this->formatFormData($freshForm),
        ];
    }

    public function getJsonParticipants()
    {
        \Log::info('getJsonParticipants');

        return Cache::store($this->getCacheStore())->remember('json_participants', 3600, function () {
            $results = DB::table('mundial_coupons')
                ->join('participants', 'mundial_coupons.participant_id', '=', 'participants.id')
                ->leftJoin('sales', 'mundial_coupons.sale_id', '=', 'sales.id')
                ->select([
                    'mundial_coupons.id as identifier',
                    'participants.name as name',
                    'mundial_coupons.code as ticket',
                    'participants.ci_number as ci_number',
                    'participants.cellphone as cellphone',
                    'mundial_coupons.status as status',
                    'participants.city as city',
                ])
                ->where('mundial_coupons.active', 1)
                ->where(function ($query) {
                    $query->where('sales.active', 1)
                        ->orWhere(function ($q) {
                            $q->whereNull('mundial_coupons.sale_id')
                                ->where('mundial_coupons.category', 'manual');
                        });
                })
                ->whereNotNull('participants.ci_number')
                ->where('participants.ci_number', '!=', '')
                ->where('participants.ci_number', '!=', '0')
                ->whereNotExists(function ($query) {
                    $query->select(DB::raw(1))
                        ->from('mundial_coupons as mc_sub')
                        ->whereColumn('mc_sub.participant_id', 'mundial_coupons.participant_id')
                        ->where('mc_sub.status', 'exchanged');
                })
                ->get();

            $data = [];
            foreach ($results as $key => $row) {
                $data[] = [
                    'identifier' => $row->identifier,
                    'count' => $key + 1,
                    'name' => $row->name ?? '',
                    'ticket' => $row->ticket,
                    'ci_number' => $row->ci_number,
                    'cellphone' => $row->cellphone,
                    'status' => $row->status,
                    'city' => $row->city ?? 'CLIENTE MINICUOTAS AL DÍA',
                    'ci_expedition' => '-',
                ];
            }

            return [
                'count' => count($data),
                'result' => $data,
            ];
        });
    }

    public function updateWinner($data)
    {
        $identifier = $data['identifier'];
        $code = $data['code'];
        $titlePrice = $data['titlePrice'];
        $prize = Prize::where('active', 1)->where('name', $titlePrice)->firstOrFail();
        $mundialCoupon = MundialCoupon::where('code', $code)
            ->where('id', $identifier)
            ->first();
        abort_if(! $mundialCoupon, 400, 'No existe el código de cupón enviado.');
        abort_if($mundialCoupon->status == 'exchanged', 400, 'El cupón ya tiene un premio vigente, el cupón no puede participar');
        $mundialCoupon->status = 'exchanged';
        $mundialCoupon->prize_id = $prize->id;
        $mundialCoupon->save();
        $prize->actual_quantity = $prize->actual_quantity - 1;
        $prize->save();

        Cache::store($this->getCacheStore())->forget('json_participants');

        return $mundialCoupon;
    }

    public function getWinnersByPrice($priceId)
    {
        $data = [];
        $mundialCoupons = MundialCoupon::with(['participant', 'prize'])
            ->has('participant')
            ->has('prize')
            ->where('prize_id', $priceId)
            ->where('status', 'exchanged')
            ->get();
        foreach ($mundialCoupons as $participantCoupon) {
            $data[] = [
                'name' => $participantCoupon->participant->name ?? '',
                'ci_number' => $participantCoupon->participant->ci_number ?? '',
                'cellphone' => $participantCoupon->participant->cellphone ?? '',
                'code' => $participantCoupon->code,
                'city' => $participantCoupon->category == 'legacy' ? $participantCoupon->participant->city ?? '' : 'CLIENTE MINICUOTAS AL DÍA',
                'price_name' => $participantCoupon->prize->name ?? '',
                'price_id' => $participantCoupon->prize->id ?? '',
                'price_order' => $participantCoupon->prize->order ?? '',
                'status' => $participantCoupon->status ?? '',
            ];
        }

        return $data;
    }

    /**
     * Genera los formularios faltantes exclusivamente para ventas elegibles (>= Bs. 1.500)
     * que quedaron sin Form debido a la regla anterior de 1 participación por CI por día.
     */
    public function backfillMissingDailyLimitForms(bool $dryRun = false): array
    {
        $sales = Sale::with(['participant', 'sale_items'])
            ->where('active', 1)
            ->doesntHave('forms')
            ->orderBy('created_at')
            ->get();

        $created = 0;
        $skipped = 0;
        $items = [];

        foreach ($sales as $sale) {
            $participant = $sale->participant;
            if (! $participant) {
                $skipped++;

                continue;
            }

            $ci = trim((string) $participant->ci_number);
            if ($ci === '' || $this->isLegalEntityName($sale->name ?: $participant->name)) {
                $skipped++;

                continue;
            }

            if (InvalidParticipant::where('ci_number', $ci)->exists()) {
                $skipped++;

                continue;
            }

            $totalAmount = (float) ($sale->total_amount ?? 0);
            if ($totalAmount <= 0) {
                $totalAmount = (float) $sale->sale_items->sum('amount');
            }

            $sphere = $this->getSphereByAmount($totalAmount);
            if (! $sphere) {
                $skipped++;

                continue;
            }

            if (! empty($sale->control_code) && Form::where('control_code', $sale->control_code)->exists()) {
                $skipped++;

                continue;
            }

            // Solo ventas bloqueadas por la regla anterior: el mismo CI ya tenía otro Form activo ese mismo día
            $saleDate = $sale->created_at ? Carbon::parse($sale->created_at)->toDateString() : null;
            $hadSameDayForm = $saleDate && Form::where('ci_number', $ci)
                ->where('status', '!=', 'invalidated')
                ->whereDate('created_at', $saleDate)
                ->exists();

            if (! $hadSameDayForm) {
                $skipped++;

                continue;
            }

            $businessUnit = strtoupper((string) ($sale->business_unit ?? ''));
            $items[] = [
                'sale_id' => $sale->id,
                'control_code' => $sale->control_code,
                'ci_number' => $ci,
                'name' => $sale->name ?: $participant->name,
                'business_unit' => $businessUnit,
                'sphere' => "{$sphere['color']} ({$sphere['tier']})",
                'total_amount' => $totalAmount,
            ];

            if ($dryRun) {
                $created++;

                continue;
            }

            DB::transaction(function () use ($sale, $participant, $ci, $sphere, $businessUnit) {
                $firstItem = $sale->sale_items->first();

                $form = Form::create([
                    'participant_id' => $participant->id,
                    'name' => $sale->name ?: $participant->name,
                    'ci_number' => $ci,
                    'cellphone' => $participant->cellphone,
                    'code' => null,
                    'invoice_url' => $sale->invoice_url,
                    'city' => $participant->city ?: $sale->city_agency,
                    'status' => 'registered',
                    'control_code' => $sale->control_code,
                    'business_unit' => $sale->business_unit,
                    'sphere_color' => $sphere['color'],
                    'sphere_tier' => $sphere['tier'],
                    'sale_id' => $sale->id,
                    'sale_item_id' => $firstItem?->id,
                    'branch_id' => null,
                    'prize_id' => null,
                    'user_id' => null,
                    'type' => 'dismac',
                ]);
            });

            $created++;
        }

        return [
            'created' => $created,
            'skipped' => $skipped,
            'items' => $items,
        ];
    }
}
