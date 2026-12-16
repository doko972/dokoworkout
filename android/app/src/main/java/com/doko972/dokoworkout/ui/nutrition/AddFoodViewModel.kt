package com.doko972.dokoworkout.ui.nutrition

import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import androidx.lifecycle.SavedStateHandle
import androidx.lifecycle.ViewModel
import androidx.lifecycle.createSavedStateHandle
import androidx.lifecycle.viewModelScope
import androidx.lifecycle.viewmodel.initializer
import androidx.lifecycle.viewmodel.viewModelFactory
import com.doko972.dokoworkout.data.Repository
import com.doko972.dokoworkout.data.api.toUserMessage
import com.doko972.dokoworkout.data.model.Food
import com.doko972.dokoworkout.data.model.NewFood
import com.doko972.dokoworkout.data.model.NewMealEntry
import com.doko972.dokoworkout.ui.formatNumber
import com.doko972.dokoworkout.ui.repository
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.Job
import kotlinx.coroutines.delay
import kotlinx.coroutines.isActive
import kotlinx.coroutines.launch
import java.time.LocalDate
import java.util.UUID

// Champs du formulaire « Créer / modifier un aliment » (valeurs pour 100 g, en texte tel que tapé).
// foodId : null = création, sinon l'aliment perso modifié.
data class CustomFoodForm(
    val foodId: Int? = null,
    val name: String = "",
    val kcal: String = "",
    val protein: String = "",
    val carbs: String = "",
    val fat: String = "",
    val portionLabel: String = "",
    val portionG: String = "",
)

// Ajout d'un aliment au journal : recherche (ou favoris et récents), puis quantité et repas
class AddFoodViewModel(savedStateHandle: SavedStateHandle, private val repository: Repository) : ViewModel() {
    // Jour et repas choisis dans l'onglet Nutrition (route nutrition/add/{date}/{meal})
    private val date: String = checkNotNull(savedStateHandle["date"])

    // Jour à venir : l'aliment est prévu (pas encore mangé)
    val isFuture = LocalDate.parse(date).isAfter(LocalDate.now())

    var query by mutableStateOf("")
        private set
    var results by mutableStateOf<List<Food>>(emptyList())
        private set
    var favorites by mutableStateOf<List<Food>>(emptyList())
        private set
    var recent by mutableStateOf<List<Food>>(emptyList())
        private set
    var searching by mutableStateOf(false)
        private set
    var error by mutableStateOf<String?>(null)
        private set

    // Aliment touché : fenêtre de quantité. clientId fixé à l'ouverture : un envoi rejoué ne fait pas de doublon.
    var selected by mutableStateOf<Food?>(null)
        private set
    var quantity by mutableStateOf("100")
    // Aliment avec portion : quantité comptée en portions (« 4 » œufs) ou en grammes
    var byPortion by mutableStateOf(false)
    var meal by mutableStateOf<String>(checkNotNull(savedStateHandle["meal"]))
    private var clientId = UUID.randomUUID().toString()

    // Formulaire « Créer un aliment » ouvert (null = fermé)
    var customForm by mutableStateOf<CustomFoodForm?>(null)

    var saving by mutableStateOf(false)
        private set
    var saveError by mutableStateOf<String?>(null)
        private set
    var added by mutableStateOf(false)   // l'écran revient alors à l'onglet Nutrition
        private set

    private var searchJob: Job? = null

    init {
        loadShortcuts()
    }

    // Favoris et derniers aliments mangés : affichés tant que la recherche est vide
    private fun loadShortcuts() {
        viewModelScope.launch {
            try {
                favorites = repository.favoriteFoods()
                recent = repository.recentFoods()
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                error = e.toUserMessage()
            }
        }
    }

    // Recherche lancée 300 ms après la dernière lettre tapée (pas un appel par lettre), dès 2 lettres
    fun changeQuery(text: String) {
        query = text
        searchJob?.cancel()
        if (text.trim().length < 2) {
            results = emptyList()
            searching = false
            return
        }
        searching = true
        searchJob = viewModelScope.launch {
            delay(300)
            try {
                results = repository.searchFoods(text.trim())
                error = null
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                error = e.toUserMessage()
            } finally {
                if (isActive) searching = false   // recherche remplacée par une plus récente : celle-ci garde l'indicateur
            }
        }
    }

    fun select(food: Food) {
        selected = food
        byPortion = food.portionG != null
        quantity = if (byPortion) "1" else "100"
        clientId = UUID.randomUUID().toString()
        saveError = null
    }

    // Bascule portions / grammes en gardant la même quantité (4 œufs <-> 200 g)
    fun changeUnit(portions: Boolean) {
        val food = selected ?: return
        val portionG = food.portionG ?: return
        if (portions == byPortion) return
        val value = quantity.trim().replace(',', '.').toDoubleOrNull()
        quantity = when {
            value == null -> quantity
            portions -> formatNumber(Math.round(value / portionG * 10) / 10.0)
            else -> formatNumber(Math.round(value * portionG * 10) / 10.0)
        }
        byPortion = portions
    }

    // Grammes de la quantité tapée (null si illisible ou hors de 1 à 5000 g)
    fun grams(): Double? {
        val portionG = selected?.portionG
        if (!byPortion || portionG == null) return parseQuantity(quantity)
        val count = quantity.trim().replace(',', '.').toDoubleOrNull() ?: return null
        return (count * portionG).takeIf { it in 1.0..5000.0 }
    }

    fun closeSelection() {
        selected = null
    }

    // Étoile : ajoute ou retire des favoris, puis met les listes à jour
    fun toggleFavorite(food: Food) {
        viewModelScope.launch {
            try {
                repository.setFavorite(food.id, !food.isFavorite)
                val update = { list: List<Food> -> list.map { if (it.id == food.id) it.copy(isFavorite = !food.isFavorite) else it } }
                results = update(results)
                recent = update(recent)
                favorites = repository.favoriteFoods()
                selected = selected?.let { if (it.id == food.id) it.copy(isFavorite = !food.isFavorite) else it }
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                error = e.toUserMessage()
            }
        }
    }

    fun add() {
        val food = selected ?: return
        val grams = grams()
        if (grams == null) {
            saveError = if (byPortion) "Nombre de portions, par exemple 4 ou 1,5." else "Quantité en grammes, entre 1 et 5000."
            return
        }
        send {
            val entry = if (isFuture) {
                NewMealEntry(date, meal, food.id, quantityG = null, plannedG = grams, clientId = clientId)
            } else {
                NewMealEntry(date, meal, food.id, quantityG = grams, plannedG = null, clientId = clientId)
            }
            repository.addMealEntry(entry)
            added = true
        }
    }

    fun openCustomForm() {
        customForm = CustomFoodForm(name = query.trim())
        saveError = null
    }

    // Son aliment perso : le formulaire rempli avec ses valeurs, pour ajouter une portion ou corriger
    fun editCustomFood(food: Food) {
        selected = null   // la fenêtre de quantité se ferme, le formulaire s'ouvre
        fun text(value: Double?) = value?.let(::formatNumber).orEmpty()
        customForm = CustomFoodForm(
            foodId = food.id,
            name = food.name,
            kcal = text(food.kcal),
            protein = text(food.proteinG),
            carbs = text(food.carbsG),
            fat = text(food.fatG),
            portionLabel = food.portionLabel.orEmpty(),
            portionG = text(food.portionG),
        )
        saveError = null
    }

    // Aliment perso : créé (ou modifié) puis sélectionné directement pour choisir la quantité
    fun saveCustomFood() {
        val form = customForm ?: return
        val numbers = listOf(form.kcal, form.protein, form.carbs, form.fat).map { it.trim().replace(',', '.').toDoubleOrNull() }
        if (form.name.isBlank() || numbers.any { it == null }) {
            saveError = "Remplis le nom et les 4 valeurs pour 100 g (0 si l'étiquette n'en indique pas)."
            return
        }
        // Portion facultative, mais le nom et le poids vont ensemble
        val portionLabel = form.portionLabel.trim().ifEmpty { null }
        val portionG = form.portionG.trim().replace(',', '.').toDoubleOrNull()
        if ((portionLabel == null) != (portionG == null)) {
            saveError = "Portion : indique son nom et son poids (ex. galette, 240), ou laisse les deux vides."
            return
        }
        val (kcal, protein, carbs, fat) = numbers.map { it!! }
        val body = NewFood(form.name.trim(), kcal, protein, carbs, fat, portionLabel, portionG)
        send {
            val food = form.foodId?.let { repository.updateFood(it, body) } ?: repository.createFood(body)
            // Listes à jour avec l'aliment modifié
            val replace = { list: List<Food> -> list.map { if (it.id == food.id) food else it } }
            results = replace(results)
            favorites = replace(favorites)
            recent = replace(recent)
            customForm = null
            select(food)
        }
    }

    private fun send(action: suspend () -> Unit) {
        saving = true
        saveError = null
        viewModelScope.launch {
            try {
                action()
            } catch (e: CancellationException) {
                throw e
            } catch (e: Exception) {
                saveError = e.toUserMessage()
            } finally {
                saving = false
            }
        }
    }

    companion object {
        val Factory = viewModelFactory { initializer { AddFoodViewModel(createSavedStateHandle(), repository()) } }
    }
}
