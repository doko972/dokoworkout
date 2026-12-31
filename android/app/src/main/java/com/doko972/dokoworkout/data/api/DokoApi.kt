package com.doko972.dokoworkout.data.api

import com.doko972.dokoworkout.data.model.AuthResponse
import com.doko972.dokoworkout.data.model.BodyMeasurement
import com.doko972.dokoworkout.data.model.Calendar
import com.doko972.dokoworkout.data.model.Cardio
import com.doko972.dokoworkout.data.model.CardioLog
import com.doko972.dokoworkout.data.model.CycleWeekRequest
import com.doko972.dokoworkout.data.model.DataResponse
import com.doko972.dokoworkout.data.model.ExerciseMax
import com.doko972.dokoworkout.data.model.ExerciseProgress
import com.doko972.dokoworkout.data.model.ExerciseRecord
import com.doko972.dokoworkout.data.model.FinishWorkoutRequest
import com.doko972.dokoworkout.data.model.FinishWorkoutResponse
import com.doko972.dokoworkout.data.model.Food
import com.doko972.dokoworkout.data.model.LoginRequest
import com.doko972.dokoworkout.data.model.MealEntry
import com.doko972.dokoworkout.data.model.MealEntryChange
import com.doko972.dokoworkout.data.model.NewCardioLog
import com.doko972.dokoworkout.data.model.NewFood
import com.doko972.dokoworkout.data.model.NewMealEntry
import com.doko972.dokoworkout.data.model.NutritionDay
import com.doko972.dokoworkout.data.model.NutritionProfile
import com.doko972.dokoworkout.data.model.NutritionSummary
import com.doko972.dokoworkout.data.model.Program
import com.doko972.dokoworkout.data.model.RegisterRequest
import com.doko972.dokoworkout.data.model.SaveMaxesRequest
import com.doko972.dokoworkout.data.model.ShoppingList
import com.doko972.dokoworkout.data.model.Skill
import com.doko972.dokoworkout.data.model.User
import com.doko972.dokoworkout.data.model.Workout
import com.doko972.dokoworkout.data.model.WeeklyGoalRequest
import com.doko972.dokoworkout.data.model.WorkoutLog
import retrofit2.Response
import retrofit2.http.Body
import retrofit2.http.DELETE
import retrofit2.http.GET
import retrofit2.http.POST
import retrofit2.http.PUT
import retrofit2.http.Path
import retrofit2.http.Query

// Routes de l'API Laravel (backoffice/routes/api.php). Retrofit écrit le code des appels à partir de ces lignes.
// Les autres routes (séances, historique...) seront ajoutées aux étapes qui les utilisent.
interface DokoApi {
    @POST("login")
    suspend fun login(@Body body: LoginRequest): AuthResponse

    @POST("register")
    suspend fun register(@Body body: RegisterRequest): AuthResponse

    // Réponse vide (204) : Response<Unit> évite à Retrofit de chercher du JSON
    @POST("logout")
    suspend fun logout(): Response<Unit>

    @GET("user")
    suspend fun me(): DataResponse<User>

    @GET("programs")
    suspend fun programs(): DataResponse<List<Program>>

    @PUT("programs/{id}/cycle")
    suspend fun setCycleWeek(@Path("id") programId: Int, @Body body: CycleWeekRequest): DataResponse<Program>

    // data = null si le compte n'a aucun programme
    @GET("workouts/next")
    suspend fun nextWorkout(): DataResponse<Workout?>

    @GET("workouts/{id}")
    suspend fun workout(@Path("id") workoutId: Int): DataResponse<Workout>

    // Séance terminée : le serveur enregistre l'historique et applique la progression
    @POST("workouts/{id}/logs")
    suspend fun finishWorkout(@Path("id") workoutId: Int, @Body body: FinishWorkoutRequest): FinishWorkoutResponse

    // 20 séances les plus récentes (première page)
    @GET("history")
    suspend fun history(): DataResponse<List<WorkoutLog>>

    @GET("history/{id}")
    suspend fun historyDetail(@Path("id") logId: Int): DataResponse<WorkoutLog>

    @GET("skills")
    suspend fun skills(): DataResponse<List<Skill>>

    // Un record par exercice déjà fait, triés par nom
    @GET("records")
    suspend fun records(): DataResponse<List<ExerciseRecord>>

    // Courbe de progression d'un exercice
    @GET("exercises/{id}/progress")
    suspend fun exerciseProgress(@Path("id") exerciseId: Int): DataResponse<ExerciseProgress>

    // Suivi du corps : toutes les mesures, de la plus ancienne à la plus récente
    @GET("body")
    suspend fun bodyMeasurements(): DataResponse<List<BodyMeasurement>>

    // Même date qu'une mesure existante : elle est remplacée
    @POST("body")
    suspend fun saveBodyMeasurement(@Body body: BodyMeasurement): DataResponse<BodyMeasurement>

    @DELETE("body/{id}")
    suspend fun deleteBodyMeasurement(@Path("id") id: Int): Response<Unit>

    @GET("calendar")
    suspend fun calendar(): DataResponse<Calendar>

    @PUT("calendar/goal")
    suspend fun saveWeeklyGoal(@Body body: WeeklyGoalRequest): DataResponse<Calendar>

    // Coach tapis : protocoles de la semaine et 20 derniers réalisés
    @GET("cardio")
    suspend fun cardio(): DataResponse<Cardio>

    @POST("cardio")
    suspend fun saveCardio(@Body body: NewCardioLog): DataResponse<CardioLog>

    // 404 tant que le profil n'est pas rempli
    @GET("nutrition/profile")
    suspend fun nutritionProfile(): DataResponse<NutritionProfile>

    @PUT("nutrition/profile")
    suspend fun saveNutritionProfile(@Body body: NutritionProfile): DataResponse<NutritionProfile>

    // Un jour : date "2026-12-16"
    @GET("nutrition/day")
    suspend fun nutritionDay(@Query("date") date: String): DataResponse<NutritionDay>

    // Bilan des derniers jours (7 à 60), jusqu'à aujourd'hui
    @GET("nutrition/summary")
    suspend fun nutritionSummary(@Query("days") days: Int): DataResponse<NutritionSummary>

    // Liste de courses de la semaine qui contient cette date
    @GET("nutrition/shopping")
    suspend fun shoppingList(@Query("date") date: String): DataResponse<ShoppingList>

    // Tous les mots de q dans le nom, favoris en tête (30 au plus)
    @GET("foods")
    suspend fun searchFoods(@Query("q") query: String): DataResponse<List<Food>>

    @GET("foods/favorites")
    suspend fun favoriteFoods(): DataResponse<List<Food>>

    // 20 derniers aliments mangés
    @GET("foods/recent")
    suspend fun recentFoods(): DataResponse<List<Food>>

    @POST("foods")
    suspend fun createFood(@Body body: NewFood): DataResponse<Food>

    // Son propre aliment perso seulement
    @PUT("foods/{id}")
    suspend fun updateFood(@Path("id") foodId: Int, @Body body: NewFood): DataResponse<Food>

    @POST("foods/{id}/favorite")
    suspend fun addFavorite(@Path("id") foodId: Int): Response<Unit>

    @DELETE("foods/{id}/favorite")
    suspend fun removeFavorite(@Path("id") foodId: Int): Response<Unit>

    @POST("meals")
    suspend fun addMealEntry(@Body body: NewMealEntry): DataResponse<MealEntry>

    @PUT("meals/{id}")
    suspend fun updateMealEntry(@Path("id") id: Int, @Body body: MealEntryChange): DataResponse<MealEntry>

    @DELETE("meals/{id}")
    suspend fun deleteMealEntry(@Path("id") id: Int): Response<Unit>

    @GET("program-templates")
    suspend fun programTemplates(): DataResponse<List<Program>>

    // {id} est remplacé par l'id du modèle choisi
    @POST("program-templates/{id}/choose")
    suspend fun chooseProgram(@Path("id") templateId: Int): DataResponse<Program>

    @GET("maxes")
    suspend fun maxes(): DataResponse<List<ExerciseMax>>

    @PUT("maxes")
    suspend fun saveMaxes(@Body body: SaveMaxesRequest): DataResponse<List<ExerciseMax>>
}
