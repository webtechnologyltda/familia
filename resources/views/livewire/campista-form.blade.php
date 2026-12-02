<div>
    @if(App\Enums\LiberacaoInscricoesStatusEnum::tryFrom($this->settings['liberacao_inscricoes_status']) == App\Enums\LiberacaoInscricoesStatusEnum::LIBERADO)
        @if($this->comprado)
            <div class="p-8 text-white" role="status">
                <h2>{{ $this->espera ? 'Família cadastrada na lista de espera' : 'Inscrição da família recebida' }}</h2>
                <p>{{ $this->espera ? 'A equipe entrará em contato quando houver vagas para toda a família.' : 'Siga as instruções de pagamento ao lado para confirmar a inscrição.' }}</p>
                <button type="button" wire:click="compraNovaPassagem">Inscrever outra família</button>
            </div>
        @else
            <form wire:submit.prevent="submitForm" class="md:p-12 mx-4 p-4">
                {{ $this->form }}
                <button type="submit" role="button"
                        class="bg-color1 rounded mt-8 p-2 w-full text-gray-800 sm:p-4 sm:max-w-full flex items-center justify-center hover:text-[20px] min-h-12 max-h-12 transition-all duration-500 text-[18px] hover:bg-[#f6b53c]">
                    <i class="bi bi-cart-fill mr-2"></i>Inscrever família
                </button>
            </form>
        @endif
    @elseif(App\Enums\LiberacaoInscricoesStatusEnum::tryFrom($this->settings['liberacao_inscricoes_status']) == App\Enums\LiberacaoInscricoesStatusEnum::TRANCADO)
        <section class="bg-transparent text-white min-h-screen flex flex-col justify-center items-center relative">
            <div class="no-tailwind">
                {!! $this->settings['liberacao_inscricoes_bloco'] !!}
            </div>
        </section>

    @elseif(App\Enums\LiberacaoInscricoesStatusEnum::tryFrom($this->settings['liberacao_inscricoes_status']) == App\Enums\LiberacaoInscricoesStatusEnum::ENCERRADO)
        <section class="text-white min-h-screen flex flex-col justify-center items-center relative">
            <div id="particles-js2" class="min-h-screen"></div>
            <div class="mx-auto max-w-screen-md text-center lg:px-2 relative">
                <div class="lg:mb-64">
                    <p class="uppercase font-bold text-2xl text-amber-500 mb-0">Inscrições Encerradas</p>
                    <p class="text-center mx-4 text-white text-sm xl:text-xl">
                        @if(\Carbon\Carbon::now() < Carbon\Carbon::create(2024,11,01,19,00,00))
                            Pronto para algo novo? A aventura está prestes a começar! 🏞️🌲
                        @else
                            Prontos, aventureiros? 🌲
                        @endif
                    </p>
                </div>

                <div class="flex justify-center">
                    <figure class="flex justify-center items-center mt-20 lg:mt-0 lg:mb-12 rounded">
                        <img src="{{ asset('img/Campfire-bro.svg') }}" alt="" class="w-full h-96 rounded-2xl animate-spin-slow">
                    </figure>
                </div>

                @if(\Carbon\Carbon::now() < Carbon\Carbon::create(2024,8,23,19,00,00))
                    <div class="row time-countdown justify-content-center p-0 mb-4 mt-0 pt-0 z-10">
                        <div id="clockForm" class="time-count"></div>
                    </div>
                @endif
            </div>
        </section>
    @endif
    <x-filament-actions::modals />
</div>
