<?php

namespace App\Controller;

use App\Repository\BanRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Ban;

final class BanController extends AbstractController
{
    public function __construct(private BanRepository $banRepository, private UserRepository $userRepository) {}

    #[Route('/api/admin/ban', name: 'app_admin_ban', methods: ['POST'])]
    public function banUser(Request $request, EntityManagerInterface $entityManager): Response
    {

        $data = json_decode($request->getContent(), true); 

        if (!$data) { 
            return $this->json(["status" => "error", "message" => "Invalid JSON data"]);
        }

        $UuidMinecraft = $request->headers->get('Authorization'); 
        if (!$UuidMinecraft) { 
            return $this->json(["status" => "error", "message" => "UuidMinecraft not provided"]); 
        } 

        $user = $this->userRepository->findOneBy(['uuidMinecraft' => $UuidMinecraft]);
        
        if(!$user) {
            return $this->json([
                'status' => 'error',
                'message' => 'User not found',
            ]);
        }

        if(!$user->getRole('ROLE_ADMIN')) {
            return $this->json([
                'status' => 'error',
                'message' => 'Unauthorized',
            ]);
        }

        $ban = new Ban();

        $ban->setUserCible($data['userCible']);
        $ban->setRaison($data['raison']);
        $ban->setDateFin($data['dateFin']);
        $ban->setIsActive(true);

        $entityManager->persist($ban); 
        $entityManager->flush();

        return $this->json([ 
            'status' => 'ok',
            'message' => 'User banned successfully',
            'result' => [ 'userId' => $ban->getId(), 'pseudo' => $ban->getUserCible(), 'raison' => $ban->getRaison(), 'dateFin' => $ban->getDateFin()->format('Y-m-d H:i:s') ]
        ]);
    }

    #[Route('/api/admin/bans', name: 'app_admin_bans', methods: ['POST'])]
    public function banList(): Response
    {   
        $bans = $this->banRepository->findAll();

        return $this->json([
            'status' => 'ok',
            'message' => 'Ban list successfully',
            'result' => $bans
        ]);
    }
}
