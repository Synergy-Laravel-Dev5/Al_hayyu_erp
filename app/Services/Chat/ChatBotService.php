<?php

namespace App\Services\Chat;

use App\Models\Chat\ChatMessage;
use App\Models\Chat\ChatConversation;
use App\Models\Booking;
use App\Models\Company;

class ChatBotService
{
    /**
     * Generate an intelligent automated response for chatbot conversation.
     */
    public static function generateResponse(string $userMessage, array $actor): string
    {
        $msg = strtolower(trim($userMessage));
        $name = $actor['name'] ?? 'User';

        if (str_contains($msg, 'salam') || str_contains($msg, 'assalam') || str_contains($msg, 'hello') || str_contains($msg, 'hi') || str_contains($msg, 'hey')) {
            return "Wa Alaikum Assalam {$name}! Welcome to Al-Afuw Munazzam Chat Support. How may I assist you today? You can ask about:\n• Quota allocation & HGO status\n• Booking status & Client details\n• System guidelines & Hajj packages";
        }

        if (str_contains($msg, 'quota') || str_contains($msg, 'allocation')) {
            $compCount = Company::count();
            return "📊 **Quota Information:**\nCurrently, there are {$compCount} active Munazzam companies registered in the system. To view or request quota allocation, please check the HGO Quota section under the Main ERP menu.";
        }

        if (str_contains($msg, 'booking') || str_contains($msg, 'pax') || str_contains($msg, 'haji')) {
            $totalBookings = Booking::count();
            return "📋 **Bookings Overview:**\nThere are currently {$totalBookings} total bookings recorded in the system. You can review passenger lists, flight itineraries, and hotel vouchers from the Bookings module.";
        }

        if (str_contains($msg, 'company') || str_contains($msg, 'hgo') || str_contains($msg, 'munazzam')) {
            return "🏢 **Munazzam Company Services:**\nCompanies can directly communicate with system users, coordinate with other HGO partner companies, and manage their assigned clients directly through this chat portal.";
        }

        if (str_contains($msg, 'rules') || str_contains($msg, 'who can chat') || str_contains($msg, 'permission')) {
            return "🔒 **Chat System Permissions:**\n1. Users can chat with other Users & all Companies.\n2. Companies can chat with Users & other Companies.\n3. Companies can chat with their own Clients.\n4. Clients can only chat with their assigned Company and staff.";
        }

        if (str_contains($msg, 'shukriya') || str_contains($msg, 'thank') || str_contains($msg, 'jazakallah')) {
            return "JazakAllahu Khair! Always happy to help. Let us know if you need anything else.";
        }

        return "Thank you for contacting Al-Afuw Munazzam Support, {$name}! Our team has received your message. You can also chat directly with system administrators or your company representative using the Contacts tab on the left.";
    }
}
