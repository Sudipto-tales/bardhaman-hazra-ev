package com.tracker.field.data

import org.junit.Assert.assertEquals
import org.junit.Assert.assertNull
import org.junit.Assert.assertTrue
import org.junit.Test

/** The /products wire contract: colours decode, absent/empty colours default to no picker. */
class ProductDtoTest {
    private val json = """
        {"products":[
          {"id":1,"name":"Storm","short_description":"Flagship · Up to 180 km",
           "images":["https://x/storm/hero.webp"],
           "colors":[
             {"name":"Orange","hex":"#F97316","image":"https://x/storm/orange.webp"},
             {"name":"Blue","hex":"#2563EB","image":"https://x/storm/blue.webp"}
           ]},
          {"id":2,"name":"Neon","images":["https://x/neon.png"],"colors":[]}
        ]}
    """.trimIndent()

    @Test fun decodesColoursAndDefaults() {
        val products = AppJson.decodeFromString(ProductsResponse.serializer(), json).products

        val storm = products.first { it.name == "Storm" }
        assertEquals(2, storm.colors.size)
        assertEquals("Orange", storm.colors[0].name)
        assertEquals("#F97316", storm.colors[0].hex)
        assertEquals("https://x/storm/orange.webp", storm.colors[0].image)
        assertEquals("Flagship · Up to 180 km", storm.shortDescription) // snake_case mapping

        val neon = products.first { it.name == "Neon" }
        assertTrue(neon.colors.isEmpty()) // no picker for models without colour photos
    }

    @Test fun missingColoursFieldDefaultsToEmpty() {
        val minimal = AppJson.decodeFromString(ProductDto.serializer(), """{"id":9,"name":"X2"}""")
        assertTrue(minimal.colors.isEmpty())
        assertNull(minimal.sku)
    }
}
