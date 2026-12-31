package com.doko972.dokoworkout.ui.navigation

// Adresses des écrans, comme les routes hash de la maquette (#/seance/3 -> "workout/3")
object Routes {
    const val LOGIN = "login"
    const val REGISTER = "register"
    const val CHOOSE_PROGRAM = "choose-program"
    const val MAXES = "maxes"
    const val HOME = "home"
    const val NUTRITION = "nutrition"                   // onglet : journal du jour
    const val SKILLS = "skills"
    const val PROFILE = "profile"
    const val WORKOUT = "workout/{workoutId}"
    const val EXERCISE = "workout/{workoutId}/run"      // exercice en cours, plein écran
    const val SUMMARY = "workout/{workoutId}/summary"   // fin de séance
    const val HISTORY_DETAIL = "history/{logId}"
    const val ERRORS = "errors"                         // journal des erreurs (depuis Profil ou Accueil)
    const val PROGRESS = "progress/{exerciseId}"        // courbes d'un exercice (depuis les records du Profil)
    const val BODY = "body"                             // suivi du corps (depuis Profil)
    const val CALENDAR = "calendar"                     // jours entraînés et série de semaines (depuis Accueil)
    const val CARDIO = "cardio"                         // coach tapis et historique cardio (depuis Accueil)
    const val CARDIO_RUN = "cardio/{protocol}"          // protocole en cours, plein écran
    const val NUTRITION_PROFILE = "nutrition/profile"   // profil nutrition et objectif du jour (depuis Profil)
    const val NUTRITION_SUMMARY = "nutrition/summary"   // bilan 14 jours (depuis l'onglet Nutrition)
    const val SHOPPING = "nutrition/shopping"           // liste de courses (depuis l'onglet Nutrition)
    const val ADD_FOOD = "nutrition/add/{date}/{meal}"  // ajout d'un aliment à un repas (depuis l'onglet Nutrition)

    fun workout(workoutId: Int) = "workout/$workoutId"
    fun exercise(workoutId: Int) = "workout/$workoutId/run"
    fun summary(workoutId: Int) = "workout/$workoutId/summary"
    fun historyDetail(logId: Int) = "history/$logId"
    fun progress(exerciseId: Int) = "progress/$exerciseId"
    fun cardioRun(protocol: String) = "cardio/$protocol"
    fun addFood(date: String, meal: String) = "nutrition/add/$date/$meal"
}
