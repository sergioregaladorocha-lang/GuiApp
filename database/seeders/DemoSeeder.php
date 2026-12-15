<?php

namespace Database\Seeders;

use App\Models\Excursion;
use App\Models\Gasto;
use App\Models\Mensaje;
use App\Models\User;
use App\Models\Viaje;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Cuenta de demo para enseñar GuiApp en el portfolio.
 *
 * Crea un usuario de demo, cuatro compañeros de viaje y un viaje a Lisboa con
 * excursiones, paradas, chat y gastos. Se puede ejecutar todas las veces que
 * haga falta: primero borra los datos de demo anteriores y los vuelve a crear.
 *
 *   php artisan db:seed --class=DemoSeeder --force
 */
class DemoSeeder extends Seeder
{
    // Sin eventos de modelo: así no se envían notificaciones push al crear datos
    use WithoutModelEvents;

    public const EMAIL = 'demo@guiapp.com';
    public const PASSWORD = 'demo1234';

    // Compañeros de viaje ficticios (no necesitan poder iniciar sesión)
    private const COMPANEROS = [
        ['name' => 'Ana Martín', 'email' => 'ana@demo.guiapp.test'],
        ['name' => 'Carlos Pérez', 'email' => 'carlos@demo.guiapp.test'],
        ['name' => 'Lucía Gómez', 'email' => 'lucia@demo.guiapp.test'],
        ['name' => 'Javier Ruiz', 'email' => 'javier@demo.guiapp.test'],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $this->borrarDemoAnterior();

            // ===== USUARIOS =====
            $demo = $this->crearUsuario('Usuario Demo', self::EMAIL, self::PASSWORD);
            [$ana, $carlos, $lucia, $javier] = array_map(
                fn ($c) => $this->crearUsuario($c['name'], $c['email'], Str::random(32)),
                self::COMPANEROS
            );
            $todos = [$demo, $ana, $carlos, $lucia, $javier];

            // ===== VIAJE =====
            // Las fechas se calculan desde hoy para que el viaje siempre parezca próximo
            $inicio = now()->addDays(20)->startOfDay();

            $viaje = Viaje::create([
                'creador_id' => $demo->id,
                'titulo' => 'Escapada a Lisboa',
                'destino' => 'Lisboa, Portugal',
                'fecha_inicio' => $inicio,
                'fecha_fin' => $inicio->copy()->addDays(4),
                'codigo_acceso' => 'DEMOLX26',
            ]);

            $viaje->miembros()->attach($demo->id);
            $viaje->miembros()->attach($ana->id, ['observaciones' => 'Vegetariana']);
            $viaje->miembros()->attach($carlos->id);
            $viaje->miembros()->attach($lucia->id, ['observaciones' => 'Alergia a los frutos secos']);
            $viaje->miembros()->attach($javier->id);

            // ===== EXCURSIONES =====
            // 1. Guiada por el usuario demo, con paradas en el mapa
            $alfama = $this->crearExcursion($viaje, $demo, [
                'titulo' => 'Tranvía 28 y barrio de Alfama',
                'descripcion' => 'Subimos en el tranvía 28 y recorremos Alfama a pie hasta el castillo. Calzado cómodo, hay cuestas.',
                'fecha' => $inicio->copy()->addDay()->setTime(10, 0),
                'punto_encuentro' => 'Praça Martim Moniz, parada del tranvía 28',
                'visibilidad' => 'abierta',
            ], [
                $ana->id => 'aceptado',
                $carlos->id => 'aceptado',
                $lucia->id => 'aceptado',
                $javier->id => 'invitado',
            ]);

            $this->crearParadas($alfama, [
                ['Praça Martim Moniz', '10:00', 38.716400, -9.136300],
                ['Miradouro da Graça', '10:45', 38.716300, -9.131400],
                ['Castelo de São Jorge', '11:30', 38.713900, -9.133500],
                ['Sé de Lisboa', '13:00', 38.709900, -9.135400],
            ]);

            $alfama->avisos()->create([
                'mensaje' => 'Llevad la tarjeta Viva Viagem cargada para el tranvía.',
            ]);

            // 2. Guiada por Ana: el usuario demo tiene una invitación pendiente
            $belem = $this->crearExcursion($viaje, $ana, [
                'titulo' => 'Belém: torre, monasterio y pasteles',
                'descripcion' => 'Visita a la Torre de Belém y al Monasterio de los Jerónimos. Terminamos probando los pastéis de Belém.',
                'fecha' => $inicio->copy()->addDays(2)->setTime(9, 30),
                'punto_encuentro' => 'Estación de Cais do Sodré',
                'visibilidad' => 'privada',
            ], [
                $demo->id => 'invitado',
                $lucia->id => 'aceptado',
                $javier->id => 'rechazado',
            ]);

            $this->crearParadas($belem, [
                ['Cais do Sodré', '09:30', 38.705900, -9.145900],
                ['Torre de Belém', '10:30', 38.691600, -9.215900],
                ['Mosteiro dos Jerónimos', '11:45', 38.697900, -9.206300],
                ['Pastéis de Belém', '13:15', 38.697500, -9.203200],
            ]);

            // 3. Guiada por Carlos, abierta a todo el grupo
            $sintra = $this->crearExcursion($viaje, $carlos, [
                'titulo' => 'Día en Sintra',
                'descripcion' => 'Tren desde Rossio. Palacio da Pena por la mañana y Quinta da Regaleira por la tarde.',
                'fecha' => $inicio->copy()->addDays(3)->setTime(8, 45),
                'punto_encuentro' => 'Estación de Rossio',
                'visibilidad' => 'abierta',
            ], [
                $demo->id => 'aceptado',
                $ana->id => 'aceptado',
                $javier->id => 'aceptado',
            ]);

            $this->crearParadas($sintra, [
                ['Estación de Rossio', '08:45', 38.714500, -9.141500],
                ['Palácio da Pena', '10:30', 38.787600, -9.390600],
                ['Quinta da Regaleira', '15:00', 38.796200, -9.396000],
            ]);

            // ===== CHAT =====
            $mensajes = [
                [$ana, '¡Qué ganas! ¿Alguien ha mirado ya restaurantes?'],
                [$carlos, 'Yo me encargo de la excursión a Sintra, os he dejado la info.'],
                [$demo, 'Perfecto. El primer día hacemos Alfama, ya está creada la excursión.'],
                [$lucia, 'Recordad que soy alérgica a los frutos secos, ojo con los dulces 😅'],
                [$javier, 'Belém no puedo, pero me apunto a todo lo demás.'],
            ];
            foreach ($mensajes as [$autor, $texto]) {
                Mensaje::create([
                    'viaje_id' => $viaje->id,
                    'user_id' => $autor->id,
                    'texto' => $texto,
                ]);
            }

            // ===== GASTOS (en céntimos) =====
            $this->crearGasto($viaje, $demo, $demo, 'Apartamento en Alfama', 62000, $todos);
            $this->crearGasto($viaje, $ana, $ana, 'Billetes de tren a Sintra', 2400, [$demo, $ana, $carlos, $javier]);
            $this->crearGasto($viaje, $carlos, $carlos, 'Cena en Bairro Alto', 13750, $todos);
        });
    }

    // Borra los usuarios de demo y todo lo que crearon (también lo que hayan añadido los visitantes)
    private function borrarDemoAnterior(): void
    {
        $emails = array_merge([self::EMAIL], array_column(self::COMPANEROS, 'email'));
        $ids = User::whereIn('email', $emails)->pluck('id');

        if ($ids->isEmpty()) {
            return;
        }

        // Los viajes no se borran en cascada al borrar el usuario creador, así que van primero.
        // Al borrarlos caen también sus excursiones, paradas, chat, fotos y gastos.
        Viaje::whereIn('creador_id', $ids)->get()->each->delete();
        User::whereIn('id', $ids)->get()->each->delete();
    }

    private function crearUsuario(string $nombre, string $email, string $password): User
    {
        $user = User::create([
            'name' => $nombre,
            'email' => $email,
            'password' => $password,
        ]);

        // email_verified_at no está en $fillable: se marca como verificado aparte
        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }

    private function crearExcursion(Viaje $viaje, User $guia, array $datos, array $participantes): Excursion
    {
        $excursion = $viaje->excursiones()->create($datos + ['guia_id' => $guia->id]);

        foreach ($participantes as $userId => $estado) {
            $excursion->participantes()->attach($userId, [
                'viaje_id' => $viaje->id,
                'estado' => $estado,
            ]);
        }

        return $excursion;
    }

    // Cada parada: [nombre, hora 'HH:MM', latitud, longitud]
    private function crearParadas(Excursion $excursion, array $paradas): void
    {
        foreach ($paradas as $i => [$nombre, $hora, $lat, $lng]) {
            [$h, $m] = explode(':', $hora);

            $excursion->paradas()->create([
                'nombre' => $nombre,
                'hora' => $excursion->fecha->copy()->setTime((int) $h, (int) $m),
                'lat' => $lat,
                'lng' => $lng,
                'orden' => $i + 1,
            ]);
        }
    }

    // Reparte el importe a partes iguales; los céntimos que sobran van a los primeros
    private function crearGasto(Viaje $viaje, User $creador, User $pagador, string $concepto, int $centimos, array $entre): void
    {
        $gasto = Gasto::create([
            'viaje_id' => $viaje->id,
            'creado_por' => $creador->id,
            'pagado_por' => $pagador->id,
            'concepto' => $concepto,
            'importe_centimos' => $centimos,
            'tipo' => 'gasto',
        ]);

        $n = count($entre);
        $base = intdiv($centimos, $n);
        $resto = $centimos % $n;

        foreach ($entre as $i => $user) {
            $gasto->participantes()->attach($user->id, [
                'parte_centimos' => $base + ($i < $resto ? 1 : 0),
                'viaje_id' => $viaje->id,
            ]);
        }
    }
}
