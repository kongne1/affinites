<?php

namespace App\Controller;
use App\Repository\CoeurRepository;
use App\Entity\Profil;
use App\Repository\ProfilRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ProfilController extends AbstractController
{
   #[Route('/profils', name: 'profil_index', methods: ['GET'])]
    public function index(Request $request, ProfilRepository $repo): Response
    {
        $ville  = trim((string) $request->query->get('ville', ''));
        $pseudo = trim((string) $request->query->get('pseudo', ''));

        return $this->render('profil/index.html.twig', [
            'profils' => $repo->rechercher($ville, $pseudo),
            'ville'   => $ville,
            'pseudo'  => $pseudo,
        ]);
    }
    
   #[Route('/profils/{id<\d+>}', name: 'profil_show', methods: ['GET'])]
    public function show(
        int $id,
        Request $request,
        ProfilRepository $repo,
        CoeurRepository $coeurRepo
    ): Response {
        $profil = $repo->find($id);
        if (!$profil) {
            throw $this->createNotFoundException('Profil introuvable');
        }

        $moi = $this->profilCourant($request, $repo);
        $envoye = false;
        $recu = false;

        if ($moi && $moi->getId() !== $profil->getId()) {
            $envoye = (bool) $coeurRepo->findOneBy(['emetteur' => $moi, 'destinataire' => $profil]);
            $recu   = (bool) $coeurRepo->findOneBy(['emetteur' => $profil, 'destinataire' => $moi]);
        }

        return $this->render('profil/show.html.twig', [
            'profil' => $profil,
            'envoye' => $envoye,
            'recu'   => $recu,
            'match'  => $envoye && $recu,
        ]);
    }

    #[Route('/profils/nouveau', name: 'profil_nouveau', methods: ['GET', 'POST'])]
    public function nouveau(Request $request, ProfilRepository $repo, EntityManagerInterface $em): Response
    {
        $valeurs = [];
        $erreurs = [];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('profil_nouveau', $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide');
            }

            $valeurs = [
                'pseudo'        => trim((string) $request->request->get('pseudo', '')),
                'dateNaissance' => trim((string) $request->request->get('dateNaissance', '')),
                'ville'         => trim((string) $request->request->get('ville', '')),
                'description'   => trim((string) $request->request->get('description', '')),
            ];

            if ($valeurs['pseudo'] === '' || mb_strlen($valeurs['pseudo']) > 50) {
                $erreurs[] = 'Le pseudo est obligatoire (50 caractères maximum).';
            } elseif ($repo->findOneBy(['pseudo' => $valeurs['pseudo']])) {
                $erreurs[] = 'Ce pseudo est déjà utilisé.';
            }

            if ($valeurs['ville'] === '' || mb_strlen($valeurs['ville']) > 100) {
                $erreurs[] = 'La ville est obligatoire (100 caractères maximum).';
            }

            if ($valeurs['description'] === '') {
                $erreurs[] = 'La présentation est obligatoire.';
            }

            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeurs['dateNaissance']);
            if (!$date || $date->format('Y-m-d') !== $valeurs['dateNaissance']) {
                $erreurs[] = 'La date de naissance est invalide.';
            } else {
                $limite = (new \DateTimeImmutable('today'))->modify('-18 years');
                if ($date > $limite) {
                    $erreurs[] = 'Vous devez avoir au moins 18 ans.';
                }
            }

            if (empty($erreurs)) {
                $profil = new Profil();
                $profil->setPseudo($valeurs['pseudo']);
                $profil->setDateNaissance($date);
                $profil->setVille($valeurs['ville']);
                $profil->setDescription($valeurs['description']);

                $em->persist($profil);
                $em->flush();

                $this->addFlash('success', 'Profil créé avec succès.');
                return $this->redirectToRoute('profil_show', ['id' => $profil->getId()]);
            }
        }

        return $this->render('profil/formulaire.html.twig', [
            'titre'      => 'Nouveau profil',
            'valeurs'    => $valeurs,
            'erreurs'    => $erreurs,
            'action'     => 'profil_nouveau',
            'parametres' => [],
            'token_id'   => 'profil_nouveau',
        ]);
    }

    #[Route('/profils/{id<\d+>}/modifier', name: 'profil_modifier', methods: ['GET', 'POST'])]
    public function modifier(int $id, Request $request, ProfilRepository $repo, EntityManagerInterface $em): Response
    {
        $profil = $repo->find($id);
        if (!$profil) {
            throw $this->createNotFoundException('Profil introuvable');
        }

        $erreurs = [];
        $valeurs = [
            'pseudo'        => $profil->getPseudo(),
            'dateNaissance' => $profil->getDateNaissance()?->format('Y-m-d') ?? '',
            'ville'         => $profil->getVille(),
            'description'   => $profil->getDescription(),
        ];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('profil_modifier_' . $id, $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide');
            }

            $valeurs = [
                'pseudo'        => trim((string) $request->request->get('pseudo', '')),
                'dateNaissance' => trim((string) $request->request->get('dateNaissance', '')),
                'ville'         => trim((string) $request->request->get('ville', '')),
                'description'   => trim((string) $request->request->get('description', '')),
            ];

            if ($valeurs['pseudo'] === '' || mb_strlen($valeurs['pseudo']) > 50) {
                $erreurs[] = 'Le pseudo est obligatoire (50 caractères maximum).';
            } else {
                $existant = $repo->findOneBy(['pseudo' => $valeurs['pseudo']]);
                if ($existant && $existant->getId() !== $profil->getId()) {
                    $erreurs[] = 'Ce pseudo est déjà utilisé.';
                }
            }

            if ($valeurs['ville'] === '' || mb_strlen($valeurs['ville']) > 100) {
                $erreurs[] = 'La ville est obligatoire (100 caractères maximum).';
            }

            if ($valeurs['description'] === '') {
                $erreurs[] = 'La présentation est obligatoire.';
            }

            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeurs['dateNaissance']);
            if (!$date || $date->format('Y-m-d') !== $valeurs['dateNaissance']) {
                $erreurs[] = 'La date de naissance est invalide.';
            } else {
                $limite = (new \DateTimeImmutable('today'))->modify('-18 years');
                if ($date > $limite) {
                    $erreurs[] = 'Vous devez avoir au moins 18 ans.';
                }
            }

            if (empty($erreurs)) {
                $profil->setPseudo($valeurs['pseudo']);
                $profil->setDateNaissance($date);
                $profil->setVille($valeurs['ville']);
                $profil->setDescription($valeurs['description']);

                $em->flush();

                $this->addFlash('success', 'Profil modifié avec succès.');
                return $this->redirectToRoute('profil_show', ['id' => $profil->getId()]);
            }
        }

        return $this->render('profil/formulaire.html.twig', [
            'titre'      => 'Modifier le profil',
            'valeurs'    => $valeurs,
            'erreurs'    => $erreurs,
            'action'     => 'profil_modifier',
            'parametres' => ['id' => $id],
            'token_id'   => 'profil_modifier_' . $id,
        ]);
    }

    #[Route('/decouvrir', name: 'profil_decouvrir', methods: ['GET'])]
    public function decouvrir(
        Request $request,
        ProfilRepository $repo,
        CoeurRepository $coeurRepo
    ): Response {
        $moi = $this->profilCourant($request, $repo);
        if (!$moi) {
            return $this->redirectToRoute('demo_connexion');
        }

        $ville     = trim((string) $request->query->get('ville', ''));
        $ageMinStr = trim((string) $request->query->get('ageMin', ''));
        $ageMaxStr = trim((string) $request->query->get('ageMax', ''));

        $ageMin = ($ageMinStr !== '' && ctype_digit($ageMinStr)) ? (int) $ageMinStr : null;
        $ageMax = ($ageMaxStr !== '' && ctype_digit($ageMaxStr)) ? (int) $ageMaxStr : null;

        $erreur = null;
        $profils = [];

        if ($ageMin !== null && $ageMax !== null && $ageMin > $ageMax) {
            $erreur = 'L\'âge minimum ne peut pas dépasser l\'âge maximum.';
        } else {
            $exclus = [$moi->getId()];
            foreach ($coeurRepo->findBy(['emetteur' => $moi]) as $coeur) {
                $exclus[] = $coeur->getDestinataire()->getId();
            }
            $profils = $repo->decouvrir($exclus, $ville, $ageMin, $ageMax);
        }

        return $this->render('profil/decouvrir.html.twig', [
            'profils' => $profils,
            'ville'   => $ville,
            'ageMin'  => $ageMinStr,
            'ageMax'  => $ageMaxStr,
            'erreur'  => $erreur,
        ]);
    }

    private function profilCourant(Request $request, ProfilRepository $repo): ?Profil
    {
        $id = $request->getSession()->get('profil_id');
        $profil = $id ? $repo->find($id) : null;
        return ($profil && $profil->isActif()) ? $profil : null;
    }
}