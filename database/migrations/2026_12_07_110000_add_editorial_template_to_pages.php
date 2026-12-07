<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table): void {
            $table->string('template', 24)->default('default');
            $table->string('editorial_image')->nullable();
            $table->jsonb('editorial_title')->nullable();
            $table->jsonb('editorial_eyebrow')->nullable();
            $table->jsonb('editorial_lead')->nullable();
            $table->jsonb('editorial_intro')->nullable();
            $table->jsonb('editorial_body')->nullable();
            $table->jsonb('editorial_quote')->nullable();
            $table->jsonb('editorial_caption')->nullable();
            $table->jsonb('editorial_signature')->nullable();
        });

        // Preserve the existing title/body, slugs, metadata and visibility.
        // On a fresh database without page 6 this intentionally does nothing.
        DB::table('pages')->where('id', 6)->whereNull('deleted_at')->update([
            'template' => 'editorial',
            'editorial_image' => 'img/IMG_2074.JPG',
            'editorial_title' => json_encode([
                'fr' => 'L\'histoire de Black Milk',
                'en' => 'The story of Black Milk',
                'es' => 'La historia de Black Milk',
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'editorial_eyebrow' => json_encode([
                'fr' => 'Elena Smirnova · Fondatrice',
                'en' => 'Elena Smirnova · Founder',
                'es' => 'Elena Smirnova · Fundadora',
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'editorial_lead' => json_encode([
                'fr' => 'Tout a commencé par un sac.',
                'en' => 'It all started with a bag.',
                'es' => 'Todo empezó con un bolso.',
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'editorial_intro' => json_encode([
                'fr' => 'Énorme, lourd, plus grand que moi. J\'avais dix-sept ans, l\'école était derrière moi, et je portais ce sac de maison en maison, chez chaque femme qui acceptait de me confier ses mains. Je ne demandais pas d\'argent. Pendant plus d\'un an, j\'ai payé mon expérience avec mon temps, et l\'on me payait en patience.

Puis est venu mon premier tarif : cinq euros. En Moldavie, c\'était une somme, et je n\'en ai jamais dépensé un seul pour moi. Ils se transformaient en billets pour Moscou, là où enseignaient les meilleurs. Je rentrais le porte-monnaie vide, avec le sentiment de m\'être rapprochée de quelque chose de grand, dont je ne connaissais pas encore le nom.',
                'en' => 'Huge, heavy, bigger than I was. I was seventeen, school was behind me, and I carried that bag from home to home, visiting every woman who was willing to entrust me with her hands. I didn\'t ask for money. For over a year, I paid for my experience with my time, and they paid me with their patience.

Then came my first fee: five euros. In Moldova, that was a considerable sum, and I never spent a single euro on myself. The money became tickets to Moscow, where the best taught. I came home with an empty wallet and the feeling that I was getting closer to something great, something I couldn\'t yet name.',
                'es' => 'Enorme, pesado, más grande que yo. Tenía diecisiete años, había terminado mis estudios y llevaba aquel bolso de casa en casa, a visitar a cada mujer que aceptaba confiarme sus manos. No pedía dinero. Durante más de un año, pagué mi experiencia con mi tiempo, y ellas me pagaban con su paciencia.

Después llegó mi primera tarifa: cinco euros. En Moldavia, era una suma considerable, y nunca gasté ni un euro en mí misma. Se convertían en billetes para Moscú, donde enseñaban los mejores. Volvía con el monedero vacío y la sensación de haberme acercado a algo grande, cuyo nombre aún desconocía.',
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'editorial_body' => json_encode([
                'fr' => '<p>Il y a eu mon propre cabinet, mes premières élèves, puis des centaines d\'élèves. Il y a eu aussi les déménagements, la faillite et des personnes qui m\'ont trahie.</p><blockquote><p>Cinq fois, j\'ai perdu tout ce que j\'avais construit. Et cinq fois, j\'ai recommencé, parce que mes mains se souvenaient de leur métier, même quand tout le reste s\'effondrait.</p></blockquote><p>Et puis le monde s\'est confiné. Des femmes venaient me voir, les mains abîmées par le gel hydroalcoolique, et aucune crème n\'y faisait rien. Je ne sais pas accepter de ne pas pouvoir aider. Nous avons cherché une formule, nous nous sommes trompés, nous l\'avons changée encore et encore. Cinq fois. Jusqu\'au jour où j\'ai vu la peau de mes clientes se transformer, de rendez-vous en rendez-vous.</p><h2>C\'est ainsi qu\'est née la cire.</h2><p>Il n\'a pas fallu en parler : les mains parlaient pour elle. D\'un petit pot est née une technique que reprennent aujourd\'hui des professionnelles du monde entier.</p><p>On a commencé à la copier. Des formatrices, de grandes marques. Aujourd\'hui, il ne reste sans doute plus une marque qui n\'ait pas sa propre cire. Au début, j\'ai eu peur. Puis notre formulateur m\'a dit : « Lena, cette formule est complexe, même pour nous. Chaque composant est intégré par étapes. Une erreur de température, et toute la composition change : il n\'y a plus aucun effet. C\'est impossible à copier. » Le temps a passé, et je l\'ai vu de mes propres yeux : personne n\'a reproduit notre succès.</p><p>Depuis, nous avons créé bien d\'autres best-sellers. La peur a laissé place à l\'audace. Aujourd\'hui, je le sais : le meilleur reste à venir.</p><p>Black Milk est né de cette histoire, à l\'image de la table de travail dont je rêvais : rien de superflu. Chaque produit est passé entre des centaines de mains de professionnelles avant d\'arriver dans les vôtres.</p>',
                'en' => '<p>Then came my own studio, my first students, and eventually hundreds of students. There were also relocations, bankruptcy and people who betrayed me.</p><blockquote><p>Five times, I lost everything I had built. And five times, I started over, because my hands remembered their craft even when everything else was falling apart.</p></blockquote><p>And then the world went into lockdown. Women came to me with hands damaged by hand sanitiser, and no cream seemed to help. I cannot accept being unable to help. We searched for a formula, made mistakes and changed it again and again. Five times. Until the day I saw my clients\' skin transform, from one appointment to the next.</p><h2>That\'s how the wax was born.</h2><p>There was no need to talk about it: the hands spoke for it. From one little jar came a technique now used by professionals around the world.</p><p>People began to copy it. Educators, major brands. Today, there is probably hardly a brand left without its own wax. At first, I was afraid. Then our formulator told me: “Lena, this formula is complex, even for us. Every ingredient is added in stages. One mistake in temperature and the entire composition changes: it no longer has any effect. It\'s impossible to copy.” Time passed, and I saw it with my own eyes: no one replicated our success.</p><p>Since then, we have created many other bestsellers. Fear has given way to boldness. Today, I know: the best is yet to come.</p><p>Black Milk grew out of this story, modelled on the worktable I dreamed of: nothing superfluous. Every product has passed through the hands of hundreds of professionals before reaching yours.</p>',
                'es' => '<p>Llegaron mi propio estudio, mis primeras alumnas y, después, cientos de alumnas. También hubo mudanzas, la quiebra y personas que me traicionaron.</p><blockquote><p>Cinco veces perdí todo lo que había construido. Y cinco veces volví a empezar, porque mis manos recordaban su oficio, incluso cuando todo lo demás se desmoronaba.</p></blockquote><p>Y entonces el mundo se confinó. Acudían a mí mujeres con las manos dañadas por el gel hidroalcohólico, y ninguna crema conseguía ayudarlas. No sé aceptar que no puedo ayudar. Buscamos una fórmula, nos equivocamos y la cambiamos una y otra vez. Cinco veces. Hasta el día en que vi cómo la piel de mis clientas se transformaba, de una cita a otra.</p><h2>Así nació la cera.</h2><p>No hizo falta hablar de ella: las manos hablaban por sí solas. De un pequeño tarro nació una técnica que hoy utilizan profesionales de todo el mundo.</p><p>Empezaron a copiarla. Formadoras, grandes marcas. Hoy probablemente apenas quede una marca que no tenga su propia cera. Al principio tuve miedo. Entonces nuestro formulador me dijo: «Lena, esta fórmula es compleja, incluso para nosotros. Cada componente se incorpora por etapas. Un error de temperatura y toda la composición cambia: deja de tener efecto. Es imposible copiarla». Pasó el tiempo y lo vi con mis propios ojos: nadie reprodujo nuestro éxito.</p><p>Desde entonces hemos creado muchos otros superventas. El miedo dio paso a la audacia. Hoy lo sé: lo mejor está por llegar.</p><p>Black Milk nació de esta historia, a imagen de la mesa de trabajo con la que soñaba: nada superfluo. Cada producto ha pasado por las manos de cientos de profesionales antes de llegar a las tuyas.</p>',
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'editorial_quote' => json_encode([
                'fr' => 'Je suis toujours cette jeune fille avec son sac. Simplement, aujourd\'hui, il contient ce que j\'ai créé moi-même.',
                'en' => 'I\'m still that young girl with her bag. Only now, it contains what I have created myself.',
                'es' => 'Sigo siendo aquella chica con su bolso. Solo que ahora contiene lo que yo misma he creado.',
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'editorial_caption' => json_encode([
                'fr' => 'Elena Smirnova, fondatrice de Black Milk',
                'en' => 'Elena Smirnova, founder of Black Milk',
                'es' => 'Elena Smirnova, fundadora de Black Milk',
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'editorial_signature' => json_encode([
                'fr' => 'Elena',
                'en' => 'Elena',
                'es' => 'Elena',
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        ]);
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table): void {
            $table->dropColumn([
                'template', 'editorial_image',
                'editorial_title', 'editorial_eyebrow', 'editorial_lead', 'editorial_intro', 'editorial_body', 'editorial_quote', 'editorial_caption', 'editorial_signature',
            ]);
        });
    }
};
