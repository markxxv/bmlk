<x-layout
    title="L'histoire de Black Milk | BLACK MILK"
    robots="noindex, nofollow"
>
    <main lang="fr" class="bg-bmlk-page text-bmlk-ink">
        <article class="mx-auto max-w-[1560px] px-3 pt-5 sm:px-5 lg:px-8">
            <header data-theme="{{ $heroTheme }}" class="home-hero relative grid min-w-0 items-center gap-8 overflow-hidden rounded-3xl px-6 pb-10 pt-8 text-[color:var(--bmc-accent)] sm:px-10 sm:pb-12 sm:pt-12 lg:grid-cols-[minmax(0,1.08fr)_minmax(0,0.92fr)] lg:gap-16 lg:px-14 lg:py-14 xl:gap-24 xl:px-16">
                <div class="min-w-0 lg:py-12">
                    <div class="flex items-center gap-3">
                        <span class="h-px w-8 shrink-0 bg-[var(--bmc-accent)] sm:w-10" aria-hidden="true"></span>
                        <p class="text-xs font-semibold uppercase tracking-widest">Elena Smirnova · Fondatrice</p>
                    </div>
                    <h1 class="mt-4 font-serif text-4xl font-medium leading-[1.08] tracking-tight sm:text-5xl">
                        L'histoire de Black Milk
                    </h1>
                    <div class="mt-8 max-w-[38rem] space-y-5 text-[17px] leading-[1.8] sm:mt-10 sm:text-lg">
                        <p>
                            <span class="mb-4 block font-serif text-3xl font-medium leading-[1.15] tracking-tight sm:text-4xl">Tout a commencé par un sac.</span>
                            Énorme, lourd, plus grand que moi. J'avais dix-sept ans, l'école était derrière moi, et je portais ce sac de maison en maison, chez chaque femme qui acceptait de me confier ses mains. Je ne demandais pas d'argent. Pendant plus d'un an, j'ai payé mon expérience avec mon temps, et l'on me payait en patience.
                        </p>
                        <p>Puis est venu mon premier tarif : cinq euros. En Moldavie, c'était une somme, et je n'en ai jamais dépensé un seul pour moi. Ils se transformaient en billets pour Moscou, là où enseignaient les meilleurs. Je rentrais le porte-monnaie vide, avec le sentiment de m'être rapprochée de quelque chose de grand, dont je ne connaissais pas encore le nom.</p>
                    </div>
                </div>

                <figure class="mx-auto w-full max-w-[32rem] min-w-0 lg:max-w-none">
                    <img
                        src="{{ asset('img/IMG_2074.JPG') }}"
                        width="1027"
                        height="1531"
                        alt="Elena Smirnova, fondatrice de Black Milk, avec un sac noir"
                        class="block h-auto w-full rounded-2xl bg-bmlk-soft"
                        fetchpriority="high"
                        decoding="async"
                    >
                    <figcaption class="mt-3 text-xs tracking-wide">Elena Smirnova, fondatrice de Black Milk</figcaption>
                </figure>
                <div class="bmlk-packaging-stripe pointer-events-none absolute inset-x-0 bottom-0" aria-hidden="true"></div>
            </header>

            <div class="mx-auto max-w-[43rem] space-y-6 px-3 py-14 sm:px-0 text-[17px] leading-[1.85] text-bmlk-ink/85 sm:space-y-7 sm:py-20 sm:text-lg lg:py-24">
                <p>Il y a eu mon propre cabinet, mes premières élèves, puis des centaines d'élèves. Il y a eu aussi les déménagements, la faillite et des personnes qui m'ont trahie.</p>

                <blockquote class="py-3 font-serif text-2xl font-medium leading-[1.45] tracking-tight text-accent sm:py-5 sm:text-3xl">
                    Cinq fois, j'ai perdu tout ce que j'avais construit. Et cinq fois, j'ai recommencé, parce que mes mains se souvenaient de leur métier, même quand tout le reste s'effondrait.
                </blockquote>

                <p>Et puis le monde s'est confiné. Des femmes venaient me voir, les mains abîmées par le gel hydroalcoolique, et aucune crème n'y faisait rien. Je ne sais pas accepter de ne pas pouvoir aider. Nous avons cherché une formule, nous nous sommes trompés, nous l'avons changée encore et encore. Cinq fois. Jusqu'au jour où j'ai vu la peau de mes clientes se transformer, de rendez-vous en rendez-vous.</p>

                <p><span class="mb-2 block font-serif text-2xl font-medium leading-snug text-accent sm:text-3xl">C'est ainsi qu'est née la cire.</span> Il n'a pas fallu en parler : les mains parlaient pour elle. D'un petit pot est née une technique que reprennent aujourd'hui des professionnelles du monde entier.</p>

                <p>On a commencé à la copier. Des formatrices, de grandes marques. Aujourd'hui, il ne reste sans doute plus une marque qui n'ait pas sa propre cire. Au début, j'ai eu peur. Puis notre formulateur m'a dit : « Lena, cette formule est complexe, même pour nous. Chaque composant est intégré par étapes. Une erreur de température, et toute la composition change : il n'y a plus aucun effet. C'est impossible à copier. » Le temps a passé, et je l'ai vu de mes propres yeux : personne n'a reproduit notre succès.</p>

                <p>Depuis, nous avons créé bien d'autres best-sellers. La peur a laissé place à l'audace. Aujourd'hui, je le sais : le meilleur reste à venir.</p>

                <p>Black Milk est né de cette histoire, à l'image de la table de travail dont je rêvais : rien de superflu. Chaque produit est passé entre des centaines de mains de professionnelles avant d'arriver dans les vôtres.</p>
            </div>

            <footer class="pb-12 sm:pb-16 lg:pb-20">
                <div class="rounded-3xl bg-bmlk-soft px-6 py-12 text-center sm:px-12 sm:py-16 lg:py-20">
                    <blockquote class="mx-auto max-w-[48rem] font-serif text-2xl font-medium leading-[1.35] tracking-tight text-accent sm:text-3xl lg:text-4xl">
                        Je suis toujours cette jeune fille avec son sac. Simplement, aujourd'hui, il contient ce que j'ai créé moi-même.
                    </blockquote>
                    <p class="mt-7 font-script text-4xl leading-none text-accent sm:text-5xl">Elena</p>
                </div>
            </footer>
        </article>
    </main>
</x-layout>
